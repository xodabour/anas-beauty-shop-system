<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Usuario.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirRole('Administrador');

$logService = new LogService($pdo);
$usuarioModel = new Usuario($pdo);
$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$filters = [
    'usuario' => trim($_GET['usuario'] ?? ''),
    'modulo' => trim($_GET['modulo'] ?? ''),
    'acao' => trim($_GET['acao'] ?? ''),
    'periodo' => trim($_GET['periodo'] ?? ''),
    'data_inicio' => trim($_GET['data_inicio'] ?? ''),
    'data_fim' => trim($_GET['data_fim'] ?? ''),
];

if ($action === 'show' && $id > 0) {
    $log = $logService->visualizar($id);
    renderView('logs/show', ['log' => $log], 'main');
    exit;
}

$logs = $logService->listar([
    'usuario' => $filters['usuario'] !== '' ? (int)$filters['usuario'] : null,
    'modulo' => $filters['modulo'] !== '' ? $filters['modulo'] : null,
    'acao' => $filters['acao'] !== '' ? $filters['acao'] : null,
    'periodo' => $filters['periodo'] !== '' ? (int)$filters['periodo'] : null,
    'data_inicio' => $filters['data_inicio'] !== '' ? $filters['data_inicio'] : null,
    'data_fim' => $filters['data_fim'] !== '' ? $filters['data_fim'] : null,
]);
$usuarios = $usuarioModel->all();

renderView('logs/index', ['logs' => $logs, 'filters' => $filters, 'usuarios' => $usuarios], 'main');
