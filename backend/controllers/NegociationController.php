<?php
class NegociationController {

    public static function store(array $body): void {
        $user      = requireAuth();
        $db        = getDB();
        $annonceId = intval($body['annonce_id']       ?? 0);
        $montant   = floatval($body['montant_propose'] ?? 0);

        if (!$annonceId || !$montant) {
            http_response_code(400);
            die(json_encode(['error' => 'Champs manquants']));
        }

        $db->prepare('INSERT INTO negociations (annonce_id, acheteur_id) VALUES (?,?)')
           ->execute([$annonceId, $user['id']]);
        $negoId = $db->lastInsertId();

        $db->prepare('INSERT INTO messages_nego (negociation_id, auteur_id, montant) VALUES (?,?,?)')
           ->execute([$negoId, $user['id'], $montant]);

        http_response_code(201);
        die(json_encode(['id' => $negoId]));
    }

    public static function show(int $id): void {
        $user = requireAuth();
        $db   = getDB();

        $stmt = $db->prepare('SELECT n.*, a.titre, a.prix as prix_original,
                              a.vendeur_id, u.pseudo as acheteur_pseudo
                              FROM negociations n
                              JOIN annonces a ON a.id = n.annonce_id
                              JOIN utilisateurs u ON u.id = n.acheteur_id
                              WHERE n.id = ?');
        $stmt->execute([$id]);
        $nego = $stmt->fetch();

        if (!$nego) {
            http_response_code(404);
            die(json_encode(['error' => 'Negociation introuvable']));
        }

        $stmt2 = $db->prepare('SELECT mn.*, u.pseudo
                               FROM messages_nego mn
                               JOIN utilisateurs u ON u.id = mn.auteur_id
                               WHERE mn.negociation_id = ?
                               ORDER BY mn.created_at ASC');
        $stmt2->execute([$id]);
        $nego['messages'] = $stmt2->fetchAll();

        die(json_encode(['negociation' => $nego]));
    }

    public static function repondre(int $id, array $body): void {
        $user    = requireAuth();
        $db      = getDB();
        $action  = $body['action']  ?? '';
        $montant = floatval($body['montant'] ?? 0);

        $stmt = $db->prepare('SELECT n.*, a.vendeur_id FROM negociations n
                              JOIN annonces a ON a.id = n.annonce_id
                              WHERE n.id = ?');
        $stmt->execute([$id]);
        $nego = $stmt->fetch();

        if (!$nego || $nego['statut'] !== 'en_cours') {
            http_response_code(400);
            die(json_encode(['error' => 'Negociation non disponible']));
        }

        if ($action === 'accepter') {
            $db->prepare('UPDATE negociations SET statut = "acceptee" WHERE id = ?')->execute([$id]);
            die(json_encode(['message' => 'Negociation acceptee']));
        } elseif ($action === 'refuser') {
            $db->prepare('UPDATE negociations SET statut = "refusee" WHERE id = ?')->execute([$id]);
            die(json_encode(['message' => 'Negociation refusee']));
        } elseif ($action === 'contreoffre' && $montant > 0) {
            $db->prepare('INSERT INTO messages_nego (negociation_id, auteur_id, montant) VALUES (?,?,?)')
               ->execute([$id, $user['id'], $montant]);
            die(json_encode(['message' => 'Contre-offre envoyee']));
        }

        http_response_code(400);
        die(json_encode(['error' => 'Action invalide']));
    }
}