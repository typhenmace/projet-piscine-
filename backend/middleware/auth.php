<?php
function requireAuth(): array {
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        die(json_encode(['error' => 'Non connecte']));
    }
    return $_SESSION['user'];
}

function requireAdmin(): void {
    $user = requireAuth();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        die(json_encode(['error' => 'Acces refuse']));
    }
}