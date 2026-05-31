<?php
class EnchereController {

    public static function index(array $params): void {
        $db   = getDB();
        $stmt = $db->prepare('SELECT e.*, a.titre, a.marque, a.taille, a.categorie,
                              u.pseudo as vendeur_pseudo,
                              MAX(oe.montant) as meilleure_offre
                              FROM encheres e
                              JOIN annonces a ON a.id = e.annonce_id
                              JOIN utilisateurs u ON u.id = a.vendeur_id
                              LEFT JOIN offres_enchere oe ON oe.enchere_id = e.id
                              WHERE e.statut = "en_cours"
                              GROUP BY e.id
                              ORDER BY e.date_fin ASC');
        $stmt->execute();
        die(json_encode(['encheres' => $stmt->fetchAll()]));
    }

    public static function show(int $id): void {
        $db   = getDB();
        $stmt = $db->prepare('SELECT e.*, a.titre, a.marque, a.taille, a.categorie, a.description,
                              a.vendeur_id, u.pseudo as vendeur_pseudo
                              FROM encheres e
                              JOIN annonces a ON a.id = e.annonce_id
                              JOIN utilisateurs u ON u.id = a.vendeur_id
                              WHERE e.id = ?');
        $stmt->execute([$id]);
        $enchere = $stmt->fetch();

        if (!$enchere) {
            http_response_code(404);
            die(json_encode(['error' => 'Enchere introuvable']));
        }

        $stmt2 = $db->prepare('SELECT oe.montant, u.pseudo
                               FROM offres_enchere oe
                               JOIN utilisateurs u ON u.id = oe.acheteur_id
                               WHERE oe.enchere_id = ?
                               ORDER BY oe.montant DESC');
        $stmt2->execute([$id]);
        $enchere['offres'] = $stmt2->fetchAll();

        die(json_encode(['enchere' => $enchere]));
    }

    public static function offrir(int $id, array $body): void {
        $user   = requireAuth();
        $db     = getDB();
        $montant = floatval($body['montant'] ?? 0);

        $stmt = $db->prepare('SELECT e.*, MAX(oe.montant) as meilleure_offre
                              FROM encheres e
                              LEFT JOIN offres_enchere oe ON oe.enchere_id = e.id
                              WHERE e.id = ?
                              GROUP BY e.id');
        $stmt->execute([$id]);
        $enchere = $stmt->fetch();

        if (!$enchere || $enchere['statut'] !== 'en_cours') {
            http_response_code(400);
            die(json_encode(['error' => 'Enchere non disponible']));
        }

        $min = ($enchere['meilleure_offre'] ?? $enchere['prix_depart']) + $enchere['mise_min'];
        if ($montant < $min) {
            http_response_code(400);
            die(json_encode(['error' => 'Offre trop basse, minimum : ' . $min]));
        }

        $db->prepare('INSERT INTO offres_enchere (enchere_id, acheteur_id, montant) VALUES (?,?,?)')
           ->execute([$id, $user['id'], $montant]);

        die(json_encode(['message' => 'Offre enregistree']));
    }
}