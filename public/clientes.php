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
    $profissionalScope = $profissionalModel->findByEmail($usuarioAtual['email'] ?? '');
}

$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: clientes.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'remove_file') {
        $fileId = (int)($_POST['remove_file'] ?? 0);
        $clienteId = (int)($_POST['cliente_id'] ?? 0);

        if ($canManage && $uploadService->removerArquivo($fileId, (int)($_SESSION['user_id'] ?? 0))) {
            $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo removido', 'clientes', $clienteId, 'Arquivo removido do cliente');
            setFlash('success', 'Arquivo removido com sucesso.');
        } elseif ($canManage) {
            setFlash('error', 'Arquivo nao encontrado.');
        } else {
            setFlash('error', 'Voce nao tem permissao para remover arquivos.');
        }

        header('Location: clientes.php?action=show&id=' . $clienteId);
        exit;
    }

    if (($_POST['acao'] ?? '') === 'toggle') {
        if ($canManage) {
            $clienteModel->deactivate((int)($_POST['toggle'] ?? 0));
            $logService->registrar($_SESSION['user_data'] ?? null, 'Clientes', 'Desativacao', 'clientes', (int)($_POST['toggle'] ?? 0), 'Cliente desativado');
            setFlash('success', 'Status do cliente atualizado.');
        } else {
            setFlash('error', 'Voce nao tem permissao para alterar clientes.');
        }

        header('Location: clientes.php');
        exit;
    }

    if (($_POST['tipo'] ?? '') === 'upload') {
        $clienteId = (int)($_POST['cliente_id'] ?? 0);

        if ($clienteId > 0 && isset($_FILES['anexo']) && $_FILES['anexo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($canManage) {
                try {
                    $uploadService->salvarArquivo($_FILES['anexo'], 'cliente', 'clientes', $clienteId, (int)($_SESSION['user_id'] ?? 0));
                    $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo enviado', 'clientes', $clienteId, 'Arquivo anexado ao cliente');
                    setFlash('success', 'Arquivo anexado com sucesso.');
                } catch (Throwable $e) {
                    setFlash('error', $e->getMessage());
                }
            } else {
                setFlash('error', 'Voce nao tem permissao para anexar arquivos.');
            }
        } else {
            setFlash('error', 'Selecione um arquivo para anexar.');
        }

        header('Location: clientes.php?action=show&id=' . $clienteId);
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para alterar clientes.');
        header('Location: clientes.php' . ($id ? '?action=show&id=' . $id : ''));
        exit;
    }

    $nome = trim($_POST['nome'] ?? '');
    if ($nome === '') {
        setFlash('error', 'O nome do cliente e obrigatorio.');
        header('Location: clientes.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    $dados = [
        'nome' => $nome,
        'telefone' => trim($_POST['telefone'] ?? ''),
        'whatsapp' => trim($_POST['whatsapp'] ?? ''),
        'instagram' => trim($_POST['instagram'] ?? ''),
        'aniversario' => trim($_POST['aniversario'] ?? '') !== '' ? trim($_POST['aniversario']) : null,
        'observacoes' => trim($_POST['observacoes'] ?? ''),
        'ativo' => isset($_POST['ativo']) ? 1 : 0,
    ];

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

$clientes = $usarEscopoProfissional
    ? ($profissionalScope ? $clienteModel->searchPorProfissional($search, (int)$profissionalScope['id']) : [])
    : $clienteModel->search($search);

renderView('clientes/index', ['clientes' => $clientes, 'search' => $search, 'canManage' => $canManage]);
