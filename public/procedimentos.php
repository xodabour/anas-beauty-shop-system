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
$categoriasAdmin = $canManage ? $categoriaModel->allComInativas() : $categorias;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: procedimentos.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'toggle') {
        if ($canManage) {
            $procedimentoId = (int)($_POST['toggle'] ?? 0);
            $procedimentoAtual = $procedimentoModel->find($procedimentoId);

            if (!$procedimentoAtual) {
                setFlash('error', 'Procedimento nao encontrado.');
            } else {
                $novoStatus = empty($procedimentoAtual['ativo']);

                if (!$novoStatus && $procedimentoModel->possuiAgendamentosFuturos($procedimentoId)) {
                    setFlash('error', 'Nao e possivel desativar este procedimento porque existem agendamentos futuros vinculados a ele.');
                } else {
                    $procedimentoModel->setStatus($procedimentoId, $novoStatus);
                    $logService->registrar($_SESSION['user_data'] ?? null, 'Procedimentos', $novoStatus ? 'Reativacao' : 'Desativacao', 'procedimentos', $procedimentoId, $novoStatus ? 'Procedimento reativado' : 'Procedimento desativado');
                    setFlash('success', 'Status do procedimento atualizado.');
                }
            }
        } else {
            setFlash('error', 'Voce nao tem permissao para alterar procedimentos.');
        }

        header('Location: procedimentos.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'categoria') {
        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para criar categorias.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoria_nome = trim($_POST['categoria_nome'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);

        if ($categoria_nome !== '') {
            $categoriaId = $categoriaModel->create(['nome' => $categoria_nome, 'ordem' => $ordem, 'ativo' => 1]);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Categorias', 'Cadastro', 'categorias_procedimentos', $categoriaId, 'Categoria cadastrada');
            setFlash('success', 'Categoria criada com sucesso.');
        }

        header('Location: procedimentos.php?action=new');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'categoria_editar') {
        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para editar categorias.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoriaId = (int)($_POST['categoria_id'] ?? 0);
        $categoriaNome = trim($_POST['categoria_nome'] ?? '');

        if ($categoriaId <= 0 || $categoriaNome === '') {
            setFlash('error', 'Informe uma categoria valida.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoriaAtual = $categoriaModel->find($categoriaId);
        if (!$categoriaAtual) {
            setFlash('error', 'Categoria nao encontrada.');
            header('Location: procedimentos.php');
            exit;
        }

        $novoStatusCategoria = isset($_POST['ativo']) ? 1 : 0;
        if (empty($novoStatusCategoria) && $categoriaModel->possuiProcedimentosAtivos($categoriaId)) {
            setFlash('error', 'Nao e possivel desativar esta categoria porque existem procedimentos ativos vinculados a ela.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoriaModel->update($categoriaId, [
            'nome' => $categoriaNome,
            'ordem' => (int)($_POST['ordem'] ?? 0),
            'ativo' => $novoStatusCategoria,
        ]);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Categorias', 'Edicao', 'categorias_procedimentos', $categoriaId, 'Categoria editada');
        setFlash('success', 'Categoria atualizada.');

        header('Location: procedimentos.php');
        exit;
    }

    if (($_POST['acao'] ?? '') === 'categoria_toggle') {
        if (!$canManage) {
            setFlash('error', 'Voce nao tem permissao para alterar categorias.');
            header('Location: procedimentos.php');
            exit;
        }

        $categoriaId = (int)($_POST['categoria_id'] ?? 0);
        $categoriaAtual = $categoriaModel->find($categoriaId);
        if ($categoriaAtual) {
            $novoStatus = empty($categoriaAtual['ativo']);
            if (!$novoStatus && $categoriaModel->possuiProcedimentosAtivos($categoriaId)) {
                setFlash('error', 'Nao e possivel desativar esta categoria porque existem procedimentos ativos vinculados a ela.');
                header('Location: procedimentos.php');
                exit;
            }

            $categoriaModel->setStatus($categoriaId, $novoStatus);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Categorias', $novoStatus ? 'Reativacao' : 'Exclusao logica', 'categorias_procedimentos', $categoriaId, $novoStatus ? 'Categoria reativada' : 'Categoria desativada');
            setFlash('success', 'Status da categoria atualizado.');
        } else {
            setFlash('error', 'Categoria nao encontrada.');
        }

        header('Location: procedimentos.php');
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);

    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para alterar procedimentos.');
        header('Location: procedimentos.php' . ($id ? '?action=show&id=' . $id : ''));
        exit;
    }
    $categoria_id = (int)($_POST['categoria_id'] ?? 0);
    $nome = preg_replace('/\s+/', ' ', trim($_POST['nome'] ?? ''));
    $descricao = trim($_POST['descricao'] ?? '');
    $duracao_minutos = (int)($_POST['duracao_minutos'] ?? 0);
    $valor = trim($_POST['valor'] ?? '');
    $valorNormalizado = str_replace(',', '.', $valor);
    $cor_agenda = strtoupper(trim($_POST['cor_agenda'] ?? ''));
    $coresPermitidas = ['#EC4899', '#F59E0B', '#10B981', '#3B82F6', '#8B5CF6', '#64748B'];
    if (!in_array($cor_agenda, $coresPermitidas, true)) {
        $cor_agenda = '#EC4899';
    }
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    if (strlen($nome) < 3) {
        setFlash('error', 'O nome do procedimento deve ter pelo menos 3 caracteres.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    if ($duracao_minutos <= 0) {
        setFlash('error', 'A duracao deve ser maior que zero.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    if ($duracao_minutos > 480) {
        setFlash('error', 'A duracao deve ter no maximo 480 minutos.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    if ($valor === '' || !is_numeric($valorNormalizado)) {
        setFlash('error', 'O valor deve ser um numero valido.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    $valorNumerico = (float)$valorNormalizado;
    if ($valorNumerico < 0) {
        setFlash('error', 'O valor nao pode ser negativo.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : ''));
        exit;
    }

    $categoriaAtual = $categoriaModel->find($categoria_id);
    if (!$categoriaAtual || empty($categoriaAtual['ativo'])) {
        setFlash('error', 'Selecione uma categoria ativa para o procedimento.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : '?action=new'));
        exit;
    }

    if ($procedimentoModel->findDuplicadoPorNomeCategoria($categoria_id, $nome, $id)) {
        setFlash('error', 'Ja existe um procedimento com este nome nesta categoria.');
        header('Location: procedimentos.php' . ($id ? '?action=edit&id=' . $id : '?action=new'));
        exit;
    }

    $dados = [
        'categoria_id' => $categoria_id,
        'nome' => $nome,
        'descricao' => $descricao,
        'duracao_minutos' => $duracao_minutos,
        'valor' => $valorNumerico,
        'cor_agenda' => $cor_agenda,
        'ativo' => $ativo,
    ];

    if ($id > 0) {
        $procedimentoModel->update($id, $dados);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Procedimentos', 'Edicao', 'procedimentos', $id, 'Procedimento editado');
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
        setFlash('error', 'Voce nao tem permissao para cadastrar procedimentos.');
        header('Location: procedimentos.php');
        exit;
    }
    renderView('procedimentos/form', ['procedimento' => null, 'mode' => 'create', 'categorias' => $categorias]);
    exit;
}

if ($action === 'edit' && $id > 0) {
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para editar procedimentos.');
        header('Location: procedimentos.php?action=show&id=' . $id);
        exit;
    }
    $procedimento = $procedimentoModel->find($id);

    if (!$procedimento) {
        setFlash('error', 'Procedimento nao encontrado.');
        header('Location: procedimentos.php');
        exit;
    }

    renderView('procedimentos/form', ['procedimento' => $procedimento, 'mode' => 'edit', 'categorias' => $categorias]);
    exit;
}

if ($action === 'show' && $id > 0) {
    $procedimento = $procedimentoModel->find($id);

    if (!$procedimento) {
        setFlash('error', 'Procedimento nao encontrado.');
        header('Location: procedimentos.php');
        exit;
    }

    renderView('procedimentos/show', ['procedimento' => $procedimento, 'canManage' => $canManage]);
    exit;
}

$procedimentos = $procedimentoModel->search($search);
renderView('procedimentos/index', ['procedimentos' => $procedimentos, 'search' => $search, 'categorias' => $categoriasAdmin, 'canManage' => $canManage]);
