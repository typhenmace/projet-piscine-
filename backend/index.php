<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AnnonceController.php';
require_once __DIR__ . '/controllers/EnchereController.php';
require_once __DIR__ . '/controllers/NegociationController.php';
require_once __DIR__ . '/controllers/PanierController.php';
require_once __DIR__ . '/controllers/NotificationController.php';

header('Access-Control-Allow-Origin: http://127.0.0.1:8888');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = rtrim(str_replace('/mercato/backend/index.php', '', $uri), '/');

$segments = explode('/', ltrim($uri, '/'));
$resource = $segments[0] ?? '';
$idRaw    = $segments[1] ?? null;
$id       = is_numeric($idRaw) ? (int)$idRaw : null;
$action   = $segments[2] ?? null;

$body = json_decode(file_get_contents('php://input'), true) ?? [];

function respond(int $code, mixed $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

match(true) {
    $resource === 'auth' && $method === 'POST' && $idRaw === null
        => AuthController::register($body),
    $resource === 'auth' && $method === 'POST' && $idRaw === 'login'
        => AuthController::login($body),
    $resource === 'auth' && $method === 'POST' && $idRaw === 'logout'
        => AuthController::logout(),
    $resource === 'auth' && $method === 'GET' && $idRaw === 'me'
        => AuthController::me(),

    $resource === 'annonces' && $method === 'GET' && $id === null
        => AnnonceController::index($_GET),
    $resource === 'annonces' && $method === 'POST' && $id === null
        => AnnonceController::store($body),
    $resource === 'annonces' && $method === 'GET' && $id !== null
        => AnnonceController::show($id),

    $resource === 'encheres' && $method === 'GET' && $id === null
        => EnchereController::index($_GET),
    $resource === 'encheres' && $method === 'GET' && $id !== null && $action === null
        => EnchereController::show($id),
    $resource === 'encheres' && $method === 'POST' && $id !== null && $action === 'offrir'
        => EnchereController::offrir($id, $body),

    $resource === 'negociations' && $method === 'POST' && $id === null
        => NegociationController::store($body),
    $resource === 'negociations' && $method === 'GET' && $id !== null
        => NegociationController::show($id),
    $resource === 'negociations' && $method === 'POST' && $id !== null && $action === 'repondre'
        => NegociationController::repondre($id, $body),

    $resource === 'panier' && $method === 'GET'
        => PanierController::index(),
    $resource === 'panier' && $method === 'POST' && $idRaw === null
        => PanierController::add($body),
    $resource === 'panier' && $method === 'DELETE' && $id !== null
        => PanierController::remove($id),
    $resource === 'panier' && $method === 'POST' && $idRaw === 'valider'
        => PanierController::valider(),

    $resource === 'notifications' && $method === 'GET'
        => NotificationController::index(),
    $resource === 'notifications' && $method === 'PUT' && $id !== null
        => NotificationController::marquerLue($id),
    $resource === 'notifications' && $method === 'PUT' && $idRaw === 'lire-tout'
        => NotificationController::marquerToutesLues(),

    default => respond(404, ['error' => 'Route introuvable'])
};