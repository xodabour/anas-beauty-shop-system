<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Usuario.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$usuarioModel = new Usuario($pdo);
$authService = new AuthService($pdo);
$logService = new LogService($pdo);
$usuarioAtual = $authService->usuarioLogado();

if (!$usuarioAtual) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessão expirada. Tente novamente.');
        header('Location: perfil.php');
        exit;
    }

    $tipo = $_POST['tipo'] ?? 'dados';

    if ($tipo === 'senha') {
        $senhaAtual = $_POST['senha_atual'] ?? '';
        $senhaNova = $_POST['senha_nova'] ?? '';
        $senhaConfirmacao = $_POST['senha_confirmacao'] ?? '';

        if ($senhaAtual === '' || $senhaNova === '' || $senhaConfirmacao === '') {
            setFlash('error', 'Preencha todos os campos de senha.');
        } elseif (strlen($senhaNova) < 6) {
            setFlash('error', 'A nova senha deve ter pelo menos 6 caracteres.');
        } elseif ($senhaNova !== $senhaConfirmacao) {
            setFlash('error', 'A confirmação de senha não confere.');
        } elseif (!($usuarioCredenciais = $usuarioModel->findById((int)$usuarioAtual['id'])) || !password_verify($senhaAtual, $usuarioCredenciais['senha'] ?? '')) {
            setFlash('error', 'A senha atual está incorreta.');
        } else {
            $usuarioModel->updateProfile((int)$usuarioAtual['id'], ['senha' => password_hash($senhaNova, PASSWORD_BCRYPT)]);
            $logService->registrar($usuarioAtual, 'Autenticação', 'Troca de senha', 'usuarios', (int)$usuarioAtual['id'], 'Senha alterada pelo usuário');
            setFlash('success', 'Senha atualizada com sucesso.');
        }
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nome === '' || $email === '') {
            setFlash('error', 'Nome e e-mail são obrigatórios.');
        } else {
            $usuarioModel->updateProfile((int)$usuarioAtual['id'], ['nome' => $nome, 'email' => $email]);
            $usuarioAtualizado = $usuarioModel->findById((int)$usuarioAtual['id']);
            $logService->registrar($usuarioAtualizado, 'Autenticação', 'Atualização de perfil', 'usuarios', (int)$usuarioAtual['id'], 'Dados pessoais atualizados');
            if ($usuarioAtualizado) {
                $authService->login($usuarioAtualizado);
            }
            setFlash('success', 'Dados atualizados com sucesso.');
        }
    }

    header('Location: perfil.php');
    exit;
}

$usuarioAtual = $authService->usuarioLogado();
renderView('perfil/index', ['usuario' => $usuarioAtual], 'main');
