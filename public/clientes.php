<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Cliente.php';
require_once __DIR__ . '/../app/Models/Profissional.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/UploadService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirPermissao(['clientes', 'meus_clientes']);

$clienteModel = new Cliente($pdo);
$profissionalModel = new Profissional($pdo);
$uploadService = new UploadService($pdo);
$logService = new LogService($pdo);
$canManage = $authService->possuiRole('Administrador');
$usuarioAtual = $authService->usuarioLogado();
$profissionalScope = null;
$usarEscopoProfissional = false;

if (!$authService->possuiPermissao('clientes') && $authService->possuiPermissao('meus_clientes')) {
    $usarEscopoProfissional = true;
    $profissionalScope = $profissionalModel->resolverPorUsuario($usuarioAtual ?? []);
}

$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$paginaAtual = max(1, (int)($_GET['page'] ?? 1));
$clientesPorPagina = 20;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: clientes.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'remove_file') {
        $fileId = (int)($_POST['remove_file'] ?? 0);
        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $clienteAtual = $clienteId > 0 ? $clienteModel->find($clienteId) : null;
        $redirect = $clienteAtual ? 'clientes.php?action=show&id=' . $clienteId : 'clientes.php';

        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para remover arquivos.');
        } elseif (!$clienteAtual) {
            setFlash('error', 'Cliente nao encontrado.');
        } elseif (!$uploadService->findPorEntidade('clientes', $clienteId, $fileId)) {
            setFlash('error', 'Arquivo nao encontrado para este cliente.');
        } elseif ($uploadService->removerArquivo($fileId, (int)($_SESSION['user_id'] ?? 0))) {
            $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo removido', 'clientes', $clienteId, 'Arquivo removido do cliente');
            setFlash('success', 'Arquivo removido com sucesso.');
        } else {
            setFlash('error', 'Nao foi possivel remover o arquivo.');
        }

        header('Location: ' . $redirect);
        exit;
    }

    if (($_POST['acao'] ?? '') === 'toggle') {
        $clienteId = (int)($_POST['toggle'] ?? 0);
        $clienteAtual = $clienteModel->find($clienteId);

        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para alterar clientes.');
        } elseif (!$clienteAtual) {
            setFlash('error', 'Cliente nao encontrado.');
        } else {
            $novoStatus = empty($clienteAtual['ativo']);
            $clienteModel->setStatus($clienteId, $novoStatus);
            $acaoLog = $novoStatus ? 'Reativacao' : 'Desativacao';
            $logService->registrar($_SESSION['user_data'] ?? null, 'Clientes', $acaoLog, 'clientes', $clienteId, $novoStatus ? 'Cliente reativado' : 'Cliente desativado');
            setFlash('success', 'Status do cliente atualizado.');
        }

        header('Location: clientes.php');
        exit;
    }

    if (($_POST['tipo'] ?? '') === 'upload') {
        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $clienteAtual = $clienteId > 0 ? $clienteModel->find($clienteId) : null;
        $redirect = $clienteAtual ? 'clientes.php?action=show&id=' . $clienteId : 'clientes.php';

        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para anexar arquivos.');
        } elseif (!$clienteAtual) {
            setFlash('error', 'Cliente nao encontrado.');
        } elseif (!isset($_FILES['anexo']) || $_FILES['anexo']['error'] === UPLOAD_ERR_NO_FILE) {
            setFlash('error', 'Selecione um arquivo para anexar.');
        } else {
            try {
                $uploadService->salvarArquivo($_FILES['anexo'], 'cliente', 'clientes', $clienteId, (int)($_SESSION['user_id'] ?? 0));
                $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo enviado', 'clientes', $clienteId, 'Arquivo anexado ao cliente');
                setFlash('success', 'Arquivo anexado com sucesso.');
            } catch (Throwable $e) {
                setFlash('error', $e->getMessage());
            }
        }

        header('Location: ' . $redirect);
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para alterar clientes.');
        header('Location: clientes.php' . ($id ? '?action=show&id=' . $id : ''));
        exit;
    }

    $validacao = $clienteModel->validarDados($_POST, $id);
    if (!empty($validacao['erros'])) {
        setFlash('error', $validacao['erros'][0]);
        header('Location: clientes.php' . ($id ? '?action=edit&id=' . $id : '?action=new'));
        exit;
    }

    $dados = $validacao['dados'];

    if ($id > 0) {
        $clienteModel->update($id, $dados);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Clientes', 'Edicao', 'clientes', $id, 'Cliente editado');
        setFlash('success', 'Cliente atualizado com sucesso.');
        header('Location: clientes.php?action=show&id=' . $id);
        exit;
    }

    $clienteId = $clienteModel->create($dados);
    $logService->registrar($_SESSION['user_data'] ?? null, 'Clientes', 'Cadastro', 'clientes', $clienteId, 'Cliente cadastrado');
    setFlash('success', 'Cliente cadastrado com sucesso.');
    header('Location: clientes.php');
    exit;
}

if ($action === 'new') {
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para cadastrar clientes.');
        header('Location: clientes.php');
        exit;
    }

    renderView('clientes/form', ['cliente' => null, 'mode' => 'create']);
    exit;
}

if ($action === 'edit' && $id > 0) {
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para editar clientes.');
        header('Location: clientes.php?action=show&id=' . $id);
        exit;
    }

    $cliente = $clienteModel->find($id);
    if (!$cliente) {
        setFlash('error', 'Cliente nao encontrado.');
        header('Location: clientes.php');
        exit;
    }

    renderView('clientes/form', ['cliente' => $cliente, 'mode' => 'edit']);
    exit;
}

if ($action === 'show' && $id > 0) {
    if ($usarEscopoProfissional && (!$profissionalScope || !$clienteModel->pertenceAoProfissional($id, (int)$profissionalScope['id']))) {
        setFlash('error', 'Cliente nao encontrado.');
        header('Location: clientes.php');
        exit;
    }

    $cliente = $clienteModel->find($id);
    if (!$cliente) {
        setFlash('error', 'Cliente nao encontrado.');
        header('Location: clientes.php');
        exit;
    }

    $historico = $clienteModel->getHistorico($id);
    $resumo = $clienteModel->getResumo($id);
    $anexos = $uploadService->listarPorEntidade('clientes', $id);
    renderView('clientes/show', [
        'cliente' => $cliente,
        'historico' => $historico,
        'resumo' => $resumo,
        'anexos' => $anexos,
        'canUpload' => $canManage,
        'canRemove' => $canManage,
        'canManage' => $canManage,
    ]);
    exit;
}

$offset = ($paginaAtual - 1) * $clientesPorPagina;
$resultadoClientes = $usarEscopoProfissional
    ? ($profissionalScope ? $clienteModel->searchPorProfissionalPaginado($search, (int)$profissionalScope['id'], $clientesPorPagina, $offset) : ['dados' => [], 'total' => 0])
    : $clienteModel->searchPaginado($search, $canManage, $clientesPorPagina, $offset);

$totalClientes = (int)($resultadoClientes['total'] ?? 0);
$totalPaginas = max(1, (int)ceil($totalClientes / $clientesPorPagina));

if ($paginaAtual > $totalPaginas) {
    $query = [];
    if ($search !== '') {
        $query['q'] = $search;
    }
    $query['page'] = $totalPaginas;
    header('Location: clientes.php?' . http_build_query($query));
    exit;
}

renderView('clientes/index', [
    'clientes' => $resultadoClientes['dados'] ?? [],
    'search' => $search,
    'canManage' => $canManage,
    'paginaAtual' => $paginaAtual,
    'totalPaginas' => $totalPaginas,
    'totalClientes' => $totalClientes,
    'clientesPorPagina' => $clientesPorPagina,
]);
