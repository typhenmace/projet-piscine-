<?php
class PanierController {

    public static function index(): void {
        $user = requireAuth();
        $db   = getDB();

        $stmt = $db->prepare('SELECT p.id, p.annonce_id, a.titre, a.prix, a.marque,
                              a.taille, a.etat, a.categorie, u.pseudo as vendeur
                              FROM paniers p
                              JOIN annonces a ON a.id = p.annonce_id
                              JOIN utilisateurs u ON u.id = a.vendeur_id
                              WHERE p.user_id = ?');
        $stmt->execute([$user['id']]);
        die(json_encode(['panier' => $stmt->fetchAll()]));
    }

    public static function add(array $body): void {
        $user      = requireAuth();
        $db        = getDB();
        $annonceId = intval($body['annonce_id'] ?? 0);

        if (!$annonceId) {
            http_response_code(400);
            die(json_encode(['error' => 'annonce_id manquant']));
        }

        try {
            $db->prepare('INSERT INTO paniers (user_id, annonce_id) VALUES (?,?)')
               ->execute([$user['id'], $annonceId]);
            die(json_encode(['message' => 'Ajoute au panier']));
        } catch (PDOException $e) {
            die(json_encode(['message' => 'Deja dans le panier']));
        }
    }

    public static function remove(int $annonceId): void {
        $user = requireAuth();
        $db   = getDB();
        $db->prepare('DELETE FROM paniers WHERE user_id = ? AND annonce_id = ?')
           ->execute([$user['id'], $annonceId]);
        die(json_encode(['message' => 'Retire du panier']));
    }

    public static function valider(): void {
        $user = requireAuth();
        $db   = getDB();

        $stmt = $db->prepare('SELECT annonce_id FROM paniers WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        $items = $stmt->fetchAll();

        if (empty($items)) {
            http_response_code(400);
            die(json_encode(['error' => 'Panier vide']));
        }

        foreach ($items as $item) {
            $db->prepare('UPDATE annonces SET statut = "vendu" WHERE id = ?')
               ->execute([$item['annonce_id']]);
        }

        $db->prepare('DELETE FROM paniers WHERE user_id = ?')->execute([$user['id']]);
        die(json_encode(['message' => 'Commande confirmee']));
    }
}