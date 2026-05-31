<?php
class AnnonceController {

    public static function index(array $params): void {
        $db   = getDB();
        $sql  = 'SELECT a.*, u.pseudo as vendeur_pseudo,
                 GROUP_CONCAT(mv.type) as modes_vente
                 FROM annonces a
                 JOIN utilisateurs u ON u.id = a.vendeur_id
                 LEFT JOIN modes_vente mv ON mv.annonce_id = a.id
                 WHERE a.statut = "disponible"';
        $vals = [];

        if (!empty($params['categorie'])) {
            $sql .= ' AND a.categorie = ?';
            $vals[] = $params['categorie'];
        }
        if (!empty($params['q'])) {
            $sql .= ' AND (a.titre LIKE ? OR a.marque LIKE ?)';
            $vals[] = '%' . $params['q'] . '%';
            $vals[] = '%' . $params['q'] . '%';
        }
        if (!empty($params['etat'])) {
            $sql .= ' AND a.etat = ?';
            $vals[] = $params['etat'];
        }
        if (!empty($params['taille'])) {
            $sql .= ' AND a.taille = ?';
            $vals[] = $params['taille'];
        }
        if (!empty($params['prix_max'])) {
            $sql .= ' AND a.prix <= ?';
            $vals[] = $params['prix_max'];
        }

        $sort = in_array($params['sort'] ?? '', ['prix', 'created_at']) ? $params['sort'] : 'created_at';
        $sql .= ' GROUP BY a.id ORDER BY a.' . $sort . ' DESC';

        $stmt = $db->prepare($sql);
        $stmt->execute($vals);
        $annonces = $stmt->fetchAll();

        foreach ($annonces as &$a) {
            $a['modes_vente'] = $a['modes_vente'] ? explode(',', $a['modes_vente']) : [];
        }

        die(json_encode(['annonces' => $annonces]));
    }

    public static function show(int $id): void {
        $db   = getDB();
        $stmt = $db->prepare('SELECT a.*, u.pseudo as vendeur_pseudo, u.note_moyenne as vendeur_note,
                              GROUP_CONCAT(mv.type) as modes_vente
                              FROM annonces a
                              JOIN utilisateurs u ON u.id = a.vendeur_id
                              LEFT JOIN modes_vente mv ON mv.annonce_id = a.id
                              WHERE a.id = ?
                              GROUP BY a.id');
        $stmt->execute([$id]);
        $annonce = $stmt->fetch();

        if (!$annonce) {
            http_response_code(404);
            die(json_encode(['error' => 'Annonce introuvable']));
        }

        $annonce['modes_vente'] = $annonce['modes_vente'] ? explode(',', $annonce['modes_vente']) : [];
        die(json_encode(['annonce' => $annonce]));
    }

    public static function store(array $body): void {
        $user = requireAuth();
        $db   = getDB();

        $titre       = trim($body['titre']       ?? '');
        $description = trim($body['description'] ?? '');
        $prix        = floatval($body['prix']     ?? 0);
        $marque      = trim($body['marque']       ?? '');
        $taille      = trim($body['taille']       ?? '');
        $etat        = $body['etat']              ?? '';
        $categorie   = $body['categorie']         ?? '';
        $modes       = $body['modes_vente']       ?? [];

        if (!$titre || !$description || !$prix || !$marque || !$taille || !$etat || !$categorie) {
            http_response_code(400);
            die(json_encode(['error' => 'Champs manquants']));
        }

        $db->prepare('INSERT INTO annonces (vendeur_id,titre,description,prix,marque,taille,etat,categorie)
                      VALUES (?,?,?,?,?,?,?,?)')
           ->execute([$user['id'],$titre,$description,$prix,$marque,$taille,$etat,$categorie]);

        $annonceId = $db->lastInsertId();

        foreach ($modes as $mode) {
            $db->prepare('INSERT INTO modes_vente (annonce_id, type) VALUES (?,?)')->execute([$annonceId, $mode]);
        }

        http_response_code(201);
        die(json_encode(['id' => $annonceId, 'message' => 'Annonce creee']));
    }

}