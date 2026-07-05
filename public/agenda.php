<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Services/AgendaService.php';
require_once __DIR__ . '/../app/Models/Cliente.php';
require_once __DIR__ . '/../app/Models/Profissional.php';
require_once __DIR__ . '/../app/Models/Procedimento.php';
require_once __DIR__ . '/../app/Models/Agendamento.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirPermissao(['agenda', 'minha_agenda']);

$agendaService = new AgendaService($pdo);
$configuracaoService = new ConfiguracaoService($pdo);
$clienteModel = new Cliente($pdo);
$logService = new LogService($pdo);
$canManage = $authService->possuiRole('Administrador');
$profissionalModel = new Profissional($pdo);
$procedimentoModel = new Procedimento($pdo);
$agendamentoModel = new Agendamento($pdo);

$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$dataSelecionada = trim($_GET['data'] ?? date('Y-m-d'));
$usuarioAtual = $authService->usuarioLogado();
$profissionalScope = null;
$usarEscopoProfissional = false;
if (!$authService->possuiPermissao('agenda') && $authService->possuiPermissao('minha_agenda')) {
    $usarEscopoProfissional = true;
    $profissionalScope = $profissionalModel->findByEmail($usuarioAtual['email'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    if (($_POST['acao'] ?? '') === 'cancel') {
        $cancelId = (int)($_POST['cancel'] ?? 0);
        if ($canManage) {
            try {
                $agendaService->cancelarAgendamento($cancelId);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Agenda', 'Agendamento cancelado', 'agendamentos', $cancelId, 'Agendamento cancelado');
                setFlash('success', 'Agendamento cancelado com sucesso.');
            } catch (Throwable $e) {
                setFlash('error', $e->getMessage());
            }
        } else {
            setFlash('error', 'Voce nao tem permissao para alterar a agenda.');
        }

        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    if (($_POST['acao'] ?? '') === 'complete') {
        $completeId = (int)($_POST['complete'] ?? 0);
        if ($canManage) {
            $agendamentoAtual = $agendamentoModel->find($completeId);

            if ($agendamentoAtual) {
                $agendamentoModel->update($completeId, [
                    'cliente_id' => (int)$agendamentoAtual['cliente_id'],
                    'profissional_id' => (int)$agendamentoAtual['profissional_id'],
                    'procedimento_id' => (int)$agendamentoAtual['procedimento_id'],
                    'status_id' => 4,
                    'data' => $agendamentoAtual['data'],
                    'hora_inicio' => $agendamentoAtual['hora_inicio'],
                    'hora_fim' => $agendamentoAtual['hora_fim'],
                    'valor' => (float)$agendamentoAtual['valor'],
                    'observacoes' => $agendamentoAtual['observacoes'],
                ]);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Agenda', 'Status alterado', 'agendamentos', $completeId, 'Agendamento concluido');
                setFlash('success', 'Agendamento concluido.');
            } else {
                setFlash('error', 'Agendamento nao encontrado.');
            }
        } else {
            setFlash('error', 'Voce nao tem permissao para alterar a agenda.');
        }

        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para alterar a agenda.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    $id = (int)($_POST['id'] ?? 0);
    $clienteId = (int)($_POST['cliente_id'] ?? 0);
    $profissionalId = (int)($_POST['profissional_id'] ?? 0);
    $procedimentoId = (int)($_POST['procedimento_id'] ?? 0);
    $data = trim($_POST['data'] ?? '');
    $horaInicio = trim($_POST['hora_inicio'] ?? '');
    $duracao = (int)($_POST['duracao'] ?? 0);
    $valor = trim($_POST['valor'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');

    $dados = [
        'cliente_id' => $clienteId,
        'profissional_id' => $profissionalId,
        'procedimento_id' => $procedimentoId,
        'data' => $data,
        'hora_inicio' => $horaInicio,
        'duracao' => $duracao,
        'valor' => $valor,
        'observacoes' => $observacoes,
    ];

    try {
        if ($id > 0) {
            $agendaService->editarAgendamento($id, $dados);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Agenda', 'Agendamento editado', 'agendamentos', $id, 'Agendamento editado');
            setFlash('success', 'Agendamento atualizado com sucesso.');
            header('Location: agenda.php?action=show&id=' . $id . '&data=' . urlencode($data));
            exit;
        }

        $agendamentoId = $agendaService->criarAgendamento($dados);
        $logService->registrar($_SESSION['user_data'] ?? null, 'Agenda', 'Agendamento criado', 'agendamentos', $agendamentoId, 'Agendamento criado');
        setFlash('success', 'Agendamento criado com sucesso.');
        header('Location: agenda.php?data=' . urlencode($data));
        exit;
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
        $action = $id > 0 ? 'edit' : 'new';
    }
}

if (isset($_GET['cancel'])) {
    setFlash('error', 'Acao invalida. Tente novamente.');
    header('Location: agenda.php?data=' . urlencode($dataSelecionada));
    exit;
}

if (isset($_GET['complete'])) {
    setFlash('error', 'Acao invalida. Tente novamente.');
    header('Location: agenda.php?data=' . urlencode($dataSelecionada));
    exit;
}

if ($action === 'new') {
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para criar agendamentos.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    $clientes = $clienteModel->search('');
    $profissionais = $profissionalModel->all();
    $procedimentos = $procedimentoModel->all();
    renderView('agenda/form', ['agendamento' => null, 'clientes' => $clientes, 'profissionais' => $profissionais, 'procedimentos' => $procedimentos, 'dataSelecionada' => $dataSelecionada, 'mode' => 'create']);
    exit;
}

if ($action === 'edit' && $id > 0) {
    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para editar agendamentos.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    $agendamento = $agendaService->listarPorData($dataSelecionada);
    if ($usarEscopoProfissional) {
        $profissionalIdEscopo = $profissionalScope ? (int)$profissionalScope['id'] : 0;
        $agendamento = array_filter($agendamento, static fn($item) => (int)($item['profissional_id'] ?? 0) === $profissionalIdEscopo);
    }
    $agendamento = current(array_filter($agendamento, static fn($item) => (int)$item['id'] === $id));

    if (!$agendamento) {
        $agendamento = $agendaService->listarPorData(date('Y-m-d'));
        if ($usarEscopoProfissional) {
            $profissionalIdEscopo = $profissionalScope ? (int)$profissionalScope['id'] : 0;
            $agendamento = array_filter($agendamento, static fn($item) => (int)($item['profissional_id'] ?? 0) === $profissionalIdEscopo);
        }
        $agendamento = current(array_filter($agendamento, static fn($item) => (int)$item['id'] === $id));
    }

    if (!$agendamento) {
        setFlash('error', 'Agendamento não encontrado.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    $clientes = $clienteModel->search('');
    $profissionais = $profissionalModel->all();
    $procedimentos = $procedimentoModel->all();
    renderView('agenda/form', ['agendamento' => $agendamento, 'clientes' => $clientes, 'profissionais' => $profissionais, 'procedimentos' => $procedimentos, 'dataSelecionada' => $dataSelecionada, 'mode' => 'edit']);
    exit;
}

if ($action === 'show' && $id > 0) {
    $agendamentos = $agendaService->listarPorData($dataSelecionada);
    if ($usarEscopoProfissional) {
        $profissionalIdEscopo = $profissionalScope ? (int)$profissionalScope['id'] : 0;
        $agendamentos = array_filter($agendamentos, static fn($item) => (int)($item['profissional_id'] ?? 0) === $profissionalIdEscopo);
    }
    $agendamento = current(array_filter($agendamentos, static fn($item) => (int)$item['id'] === $id));

    if (!$agendamento) {
        setFlash('error', 'Agendamento não encontrado.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    renderView('agenda/show', ['agendamento' => $agendamento, 'canManage' => $canManage, 'dataSelecionada' => $dataSelecionada]);
    exit;
}

$agendamentos = $agendaService->listarPorData($dataSelecionada);
if ($usarEscopoProfissional) {
    $profissionalIdEscopo = $profissionalScope ? (int)$profissionalScope['id'] : 0;
    $agendamentos = array_filter($agendamentos, static fn($item) => (int)($item['profissional_id'] ?? 0) === $profissionalIdEscopo);
}
renderView('agenda/index', [
    'agendamentos' => $agendamentos,
    'dataSelecionada' => $dataSelecionada,
    'canManage' => $canManage,
    'horarioDia' => $configuracaoService->horarioPorData($dataSelecionada),
    'feriado' => $configuracaoService->verificarFeriado($dataSelecionada),
]);
