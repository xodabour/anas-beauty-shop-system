<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Usuario.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

if (isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

$usuarioModel = new Usuario($pdo);
$authService = new AuthService($pdo);
$logService = new LogService($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessão expirada. Tente novamente.');
        header('Location: login.php');
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email !== '' && $senha !== '') {
        $user = $usuarioModel->findByEmail($email);

        if ($user && password_verify($senha, $user['senha'])) {
            $authService->login($user);
            $logService->registrar($user, 'Autenticação', 'Login', 'usuarios', (int)($user['id'] ?? 0), 'Login realizado com sucesso');
            header('Location: dashboard.php');
            exit;
        }

        setFlash('error', 'E-mail ou senha inválidos.');
    } else {
        setFlash('error', 'Informe seu e-mail e senha.');
    }
}

renderView('auth/login', [], 'auth');
