<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Profissional.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirPermissao('profissionais');

$profissionalModel = new Profissional($pdo);
$logService = new LogService($pdo);
$canManage = $authService->possuiRole('Administrador');
$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessão expirada. Tente novamente.');
        header('Location: profissionais.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'toggle') {
        if ($canManage) {
            $profissionalModel->deactivate((int)$_POST['toggle']);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Profissionais', 'Desativação', 'profissionais', (int)$_POST['toggle'], 'Profissional desativado');
            setFlash('success', 'Status do profissional atualizado.');
        } else {
            setFlash('error', 'Você não tem permissão para alterar profissionais.');
        }

        header('Location: profissionais.php');
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);

    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para alterar profissionais.');
        header('Location: profissionais.php' . ($id ? '?action=show&id=' . $id : ''));
        exit;
    }
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cor_agenda = trim($_POST['cor_agenda'] ?? '');
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $cor_agenda)) {
        $cor_agenda = '#EC4899';
    }
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    if ($nome === '') {
        setFlash('error', 'O nome do profissional é obrigatório.');
        header('Location: profissionais.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    $dados = [
        'nome' => $nome,
        'telefone' => $telefone,
        'email' => $email,
        'cor_agenda' => $cor_agenda,
        'ativo' => $ativo,
    ];

    if ($id > 0) {
        $profissionalModel->update($id, $dados);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Profissionais', 'Edição', 'profissionais', $id, 'Profissional editado');
        setFlash('success', 'Profissional atualizado com sucesso.');
        header('Location: profissionais.php?action=show&id=' . $id);
        exit;
    }

    $profissionalId = $profissionalModel->create($dados);
    $logService->registrar($_SESSION['user_data'] ?? null, 'Profissionais', 'Cadastro', 'profissionais', $profissionalId, 'Profissional cadastrado');
    setFlash('success', 'Profissional cadastrado com sucesso.');
    header('Location: profissionais.php');
    exit;
}

if ($action === 'new') {
    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para cadastrar profissionais.');
        header('Location: profissionais.php');
        exit;
    }
    renderView('profissionais/form', ['profissional' => null, 'mode' => 'create']);
    exit;
}

if ($action === 'edit' && $id > 0) {
    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para editar profissionais.');
        header('Location: profissionais.php?action=show&id=' . $id);
        exit;
    }
    $profissional = $profissionalModel->find($id);

    if (!$profissional) {
        setFlash('error', 'Profissional não encontrado.');
        header('Location: profissionais.php');
        exit;
    }

    renderView('profissionais/form', ['profissional' => $profissional, 'mode' => 'edit']);
    exit;
}

if ($action === 'show' && $id > 0) {
    $profissional = $profissionalModel->find($id);

    if (!$profissional) {
        setFlash('error', 'Profissional não encontrado.');
        header('Location: profissionais.php');
        exit;
    }

    renderView('profissionais/show', ['profissional' => $profissional, 'canManage' => $canManage]);
    exit;
}

$profissionais = $profissionalModel->search($search);
renderView('profissionais/index', ['profissionais' => $profissionais, 'search' => $search, 'canManage' => $canManage]);
