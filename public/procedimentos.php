<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Procedimento.php';
require_once __DIR__ . '/../app/Models/CategoriaProcedimento.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirPermissao('procedimentos');

$procedimentoModel = new Procedimento($pdo);
$logService = new LogService($pdo);
$categoriaModel = new CategoriaProcedimento($pdo);
$canManage = $authService->possuiRole('Administrador');
$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$categorias = $categoriaModel->all();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessão expirada. Tente novamente.');
        header('Location: procedimentos.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'toggle') {
        if ($canManage) {
            $procedimentoModel->deactivate((int)$_POST['toggle']);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Procedimentos', 'Desativação', 'procedimentos', (int)$_POST['toggle'], 'Procedimento desativado');
            setFlash('success', 'Status do procedimento atualizado.');
        } else {
            setFlash('error', 'Você não tem permissão para alterar procedimentos.');
        }

        header('Location: procedimentos.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'categoria') {
        if (!$canManage) {
            setFlash('error', 'Você não tem permissão para criar categorias.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoria_nome = trim($_POST['categoria_nome'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);

        if ($categoria_nome !== '') {
            $categoriaModel->create(['nome' => $categoria_nome, 'ordem' => $ordem]);
            setFlash('success', 'Categoria criada com sucesso.');
        }

        header('Location: procedimentos.php?action=new');
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);

    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para alterar procedimentos.');
        header('Location: procedimentos.php' . ($id ? '?action=show&id=' . $id : ''));
        exit;
    }
    $categoria_id = (int)($_POST['categoria_id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $duracao_minutos = (int)($_POST['duracao_minutos'] ?? 0);
    $valor = trim($_POST['valor'] ?? '');
    $cor_agenda = trim($_POST['cor_agenda'] ?? '');
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $cor_agenda)) {
        $cor_agenda = '#EC4899';
    }
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    if ($nome === '') {
        setFlash('error', 'O nome do procedimento é obrigatório.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    if ($duracao_minutos <= 0) {
        setFlash('error', 'A duração deve ser maior que zero.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    if ($valor === '' || !is_numeric(str_replace(',', '.', $valor))) {
        setFlash('error', 'O valor deve ser um número válido.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    $dados = [
        'categoria_id' => $categoria_id,
        'nome' => $nome,
        'descricao' => $descricao,
        'duracao_minutos' => $duracao_minutos,
        'valor' => (float)str_replace(',', '.', $valor),
        'cor_agenda' => $cor_agenda,
        'ativo' => $ativo,
    ];

    if ($id > 0) {
        $procedimentoModel->update($id, $dados);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Procedimentos', 'Edição', 'procedimentos', $id, 'Procedimento editado');
        setFlash('success', 'Procedimento atualizado com sucesso.');
        header('Location: procedimentos.php?action=show&id=' . $id);
        exit;
    }

    $procedimentoId = $procedimentoModel->create($dados);
    $logService->registrar($_SESSION['user_data'] ?? null, 'Procedimentos', 'Cadastro', 'procedimentos', $procedimentoId, 'Procedimento cadastrado');
    setFlash('success', 'Procedimento cadastrado com sucesso.');
    header('Location: procedimentos.php');
    exit;
}

if ($action === 'new') {
    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para cadastrar procedimentos.');
        header('Location: procedimentos.php');
        exit;
    }
    renderView('procedimentos/form', ['procedimento' => null, 'mode' => 'create', 'categorias' => $categorias]);
    exit;
}

if ($action === 'edit' && $id > 0) {
    if (!$canManage) {
        setFlash('error', 'Você não tem permissão para editar procedimentos.');
        header('Location: procedimentos.php?action=show&id=' . $id);
        exit;
    }
    $procedimento = $procedimentoModel->find($id);

    if (!$procedimento) {
        setFlash('error', 'Procedimento não encontrado.');
        header('Location: procedimentos.php');
        exit;
    }

    renderView('procedimentos/form', ['procedimento' => $procedimento, 'mode' => 'edit', 'categorias' => $categorias]);
    exit;
}

if ($action === 'show' && $id > 0) {
    $procedimento = $procedimentoModel->find($id);

    if (!$procedimento) {
        setFlash('error', 'Procedimento não encontrado.');
        header('Location: procedimentos.php');
        exit;
    }

    renderView('procedimentos/show', ['procedimento' => $procedimento, 'canManage' => $canManage]);
    exit;
}

$procedimentos = $procedimentoModel->search($search);
renderView('procedimentos/index', ['procedimentos' => $procedimentos, 'search' => $search, 'categorias' => $categorias, 'canManage' => $canManage]);
