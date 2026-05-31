<?php
class NotificationController {

    public static function index(): void {
        $user = requireAuth();
        $db   = getDB();

        $stmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
        $stmt->execute([$user['id']]);
        die(json_encode(['notifications' => $stmt->fetchAll()]));
    }

    public static function marquerLue(int $id): void {
        $user = requireAuth();
        $db   = getDB();
        $db->prepare('UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?')
           ->execute([$id, $user['id']]);
        die(json_encode(['message' => 'Notification lue']));
    }

    public static function marquerToutesLues(): void {
        $user = requireAuth();
        $db   = getDB();
        $db->prepare('UPDATE notifications SET lu = 1 WHERE user_id = ?')
           ->execute([$user['id']]);
        die(json_encode(['message' => 'Toutes lues']));
    }
}