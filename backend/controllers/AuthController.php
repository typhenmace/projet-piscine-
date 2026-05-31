<?php
class AuthController {

    public static function register(array $body): void {
        $pseudo = trim($body['pseudo'] ?? '');
        $email  = trim($body['email']  ?? '');
        $mdp    = $body['mot_de_passe'] ?? '';

        if (!$pseudo || !$email || !$mdp) {
            http_response_code(400);
            die(json_encode(['error' => 'Champs manquants']));
        }

        $db   = getDB();
        $hash = password_hash($mdp, PASSWORD_BCRYPT);

        try {
            $db->prepare('INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?,?,?)')
               ->execute([$pseudo, $email, $hash]);
            $id   = $db->lastInsertId();
            $user = ['id' => $id, 'pseudo' => $pseudo, 'email' => $email, 'role' => 'user'];
            $_SESSION['user'] = $user;
            http_response_code(201);
            die(json_encode(['user' => $user]));
        } catch (PDOException $e) {
            http_response_code(409);
            die(json_encode(['error' => 'Pseudo ou email deja utilise']));
        }
    }

    public static function login(array $body): void {
        $email = trim($body['email'] ?? '');
        $mdp   = $body['mot_de_passe'] ?? '';

        if (!$email || !$mdp) {
            http_response_code(400);
            die(json_encode(['error' => 'Champs manquants']));
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM utilisateurs WHERE email = ? AND est_actif = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($mdp, $user['mot_de_passe'])) {
            http_response_code(401);
            die(json_encode(['error' => 'Email ou mot de passe incorrect']));
        }

        unset($user['mot_de_passe']);
        $_SESSION['user'] = $user;
        die(json_encode(['user' => $user]));
    }

    public static function logout(): void {
        session_destroy();
        die(json_encode(['message' => 'Deconnecte']));
    }

    public static function me(): void {
        if (empty($_SESSION['user'])) {
            http_response_code(401);
            die(json_encode(['error' => 'Non connecte']));
        }
        die(json_encode(['user' => $_SESSION['user']]));
    }
}