<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../controllers/TorneioController.php';
require_once __DIR__ . '/../controllers/EquipeController.php';
require_once __DIR__ . '/../controllers/PartidaController.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Normaliza prefixos opcionais (/backend/index.php ou /backend) e barra final.
$caminho = preg_replace('#^/backend(/index\.php)?#', '', $caminho) ?: '/';
if ($caminho !== '/') {
    $caminho = rtrim($caminho, '/');
}

// HEALTH CHECK
if ($caminho === '/health' && $metodo === 'GET') {
    resposta(['status' => 'ok']);
}

// ROTAS DE TORNEIOS
if ($caminho === '/torneios') {
    if ($metodo === 'GET') listarTorneios($pdo);
    if ($metodo === 'POST') criarTorneio($pdo);
}

if (preg_match('#^/torneios/(\d+)$#', $caminho, $m)) {
    $id = (int) $m[1];
    if ($metodo === 'GET') buscarTorneio($pdo, $id);
    if ($metodo === 'PUT') atualizarTorneio($pdo, $id);
    if ($metodo === 'DELETE') excluirTorneio($pdo, $id);
}

if (preg_match('#^/torneios/(\d+)/equipes$#', $caminho, $m) && $metodo === 'GET') {
    listarEquipes($pdo, (int) $m[1]);
}

if (preg_match('#^/torneios/(\d+)/partidas$#', $caminho, $m) && $metodo === 'GET') {
    listarPartidas($pdo, (int) $m[1]);
}

if (preg_match('#^/torneios/(\d+)/classificacao$#', $caminho, $m) && $metodo === 'GET') {
    classificacaoTorneio($pdo, (int) $m[1]);
}

// ROTAS DE EQUIPES
if ($caminho === '/equipes') {
    if ($metodo === 'GET') listarEquipes($pdo);
    if ($metodo === 'POST') criarEquipe($pdo);
}

if (preg_match('#^/equipes/(\d+)$#', $caminho, $m)) {
    $id = (int) $m[1];
    if ($metodo === 'GET') buscarEquipe($pdo, $id);
    if ($metodo === 'PUT') atualizarEquipe($pdo, $id);
    if ($metodo === 'DELETE') excluirEquipe($pdo, $id);
}

// ROTAS DE PARTIDAS
if ($caminho === '/partidas') {
    if ($metodo === 'GET') listarPartidas($pdo);
    if ($metodo === 'POST') criarPartida($pdo);
}

if (preg_match('#^/partidas/(\d+)$#', $caminho, $m)) {
    $id = (int) $m[1];
    if ($metodo === 'GET') buscarPartida($pdo, $id);
    if ($metodo === 'PUT') atualizarPartida($pdo, $id);
    if ($metodo === 'DELETE') excluirPartida($pdo, $id);
}

if (preg_match('#^/partidas/(\d+)/placar$#', $caminho, $m) && ($metodo === 'PATCH' || $metodo === 'PUT')) {
    atualizarPlacarPartida($pdo, (int) $m[1]);
}

resposta(['erro' => 'Rota não encontrada.'], 404);
