<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

$authService = new AuthService($pdo);
$logService = new LogService($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: dashboard.php');
    exit;
}

$usuarioLogado = $authService->usuarioLogado();
$authService->logout();
$logService->registrar($usuarioLogado, 'Autenticação', 'Logout', 'usuarios', (int)($usuarioLogado['id'] ?? 0), 'Logout realizado');
header('Location: login.php');
exit;
