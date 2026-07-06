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
require_once __DIR__ . '/../app/Models/Pagamento.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/LogService.php';
require_once __DIR__ . '/../app/Services/PagamentoService.php';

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
$pagamentoModel = new Pagamento($pdo);
$pagamentoService = new PagamentoService($pdo);
$statusOptions = $agendamentoModel->statusOptions();
$statusPadraoId = $agendamentoModel->statusIdPadrao() ?? $agendamentoModel->primeiroStatusId();
$statusIdsAgenda = $agendamentoModel->statusIdsPorNomes([
    'agendado' => ['Agendado'],
    'confirmado' => ['Confirmado'],
    'em_atendimento' => ['Em atendimento'],
    'concluido' => ['Concluido', 'Concluído'],
    'cancelado' => ['Cancelado'],
    'faltou' => ['Faltou'],
]);

$action = $_GET['action'] ?? 'index';
$id = (int)($_GET['id'] ?? 0);
$dataSelecionada = trim($_GET['data'] ?? date('Y-m-d'));
$usuarioAtual = $authService->usuarioLogado();
$profissionalScope = null;
$usarEscopoProfissional = false;
if (!$authService->possuiPermissao('agenda') && $authService->possuiPermissao('minha_agenda')) {
    $usarEscopoProfissional = true;
    $profissionalScope = $profissionalModel->resolverPorUsuario($usuarioAtual ?? []);
}

function montarProcedimentosPorProfissional(array $profissionais, array $procedimentos, Profissional $profissionalModel): array
{
    $mapa = [];

    foreach ($profissionais as $profissional) {
        $profissionalId = (int)($profissional['id'] ?? 0);
        if ($profissionalId <= 0) {
            continue;
        }

        $mapa[$profissionalId] = [];

        foreach ($procedimentos as $procedimento) {
            $procedimentoId = (int)($procedimento['id'] ?? 0);
            if ($procedimentoId > 0 && $profissionalModel->executaProcedimento($profissionalId, $procedimentoId)) {
                $mapa[$profissionalId][] = $procedimentoId;
            }
        }
    }

    return $mapa;
}

function montarStatusFinanceiroAgenda(array $agendamentos, Pagamento $pagamentoModel): array
{
    $agendamentoIds = array_map(static fn($agendamento) => (int)($agendamento['id'] ?? 0), $agendamentos);
    $totaisRecebidos = $pagamentoModel->totaisRecebidosPorAgendamentos($agendamentoIds);
    $statusFinanceiro = [];

    foreach ($agendamentos as $agendamento) {
        $agendamentoId = (int)($agendamento['id'] ?? 0);
        $valor = round((float)($agendamento['valor'] ?? 0), 2);
        if ($agendamentoId <= 0 || $valor <= 0) {
            continue;
        }

        $totalRecebido = round((float)($totaisRecebidos[$agendamentoId] ?? 0), 2);
        if ($totalRecebido >= $valor) {
            $statusFinanceiro[$agendamentoId] = [
                'label' => 'Pago',
                'class' => 'bg-emerald-100 text-emerald-700',
            ];
        } elseif ($totalRecebido > 0) {
            $statusFinanceiro[$agendamentoId] = [
                'label' => 'Parcial',
                'class' => 'bg-amber-100 text-amber-700',
            ];
        } else {
            $statusFinanceiro[$agendamentoId] = [
                'label' => 'Pendente',
                'class' => 'bg-slate-100 text-slate-700',
            ];
        }
    }

    return $statusFinanceiro;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: agenda.php?data=' . urlencode($dataSelecionada));
        exit;
    }

    if (($_POST['acao'] ?? '') === 'registrar_pagamento') {
        $agendamentoId = (int)($_POST['agendamento_id'] ?? 0);
        $agendamentoAtual = $agendamentoModel->find($agendamentoId);
        $redirectData = $agendamentoAtual['data'] ?? $dataSelecionada;

        if ($canManage) {
            try {
                $pagamentoId = $pagamentoService->registrar([
                    'agendamento_id' => $agendamentoId,
                    'forma_pagamento_id' => (int)($_POST['forma_pagamento_id'] ?? 0),
                    'valor' => trim($_POST['valor'] ?? ''),
                    'observacoes' => trim($_POST['observacoes'] ?? ''),
                ]);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Pagamentos', 'Cadastro', 'pagamentos', $pagamentoId, 'Pagamento registrado manualmente');
                setFlash('success', 'Pagamento registrado com sucesso.');
            } catch (Throwable $e) {
                setFlash('error', $e->getMessage());
            }
        } else {
            setFlash('error', 'Voce nao tem permissao para registrar pagamento.');
        }

        header('Location: agenda.php?action=show&id=' . $agendamentoId . '&data=' . urlencode($redirectData));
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
            try {
                $agendamentoAtual = $agendamentoModel->find($completeId);

                if ($agendamentoAtual) {
                    $statusConcluido = $agendamentoModel->statusIdPorNomes(['Concluido', 'Concluído']);
                    if ($statusConcluido === null) {
                        throw new RuntimeException('Status Concluido nao encontrado.');
                    }

                    $agendamentoModel->update($completeId, [
                        'cliente_id' => (int)$agendamentoAtual['cliente_id'],
                        'profissional_id' => (int)$agendamentoAtual['profissional_id'],
                        'procedimento_id' => (int)$agendamentoAtual['procedimento_id'],
                        'status_id' => $statusConcluido,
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
            } catch (Throwable $e) {
                setFlash('error', $e->getMessage());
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
    $statusId = isset($_POST['status_id']) ? (int)$_POST['status_id'] : null;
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
    if ($statusId !== null && $statusId > 0) {
        $dados['status_id'] = $statusId;
    }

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
    $procedimentosPorProfissional = montarProcedimentosPorProfissional($profissionais, $procedimentos, $profissionalModel);
    renderView('agenda/form', ['agendamento' => null, 'clientes' => $clientes, 'profissionais' => $profissionais, 'procedimentos' => $procedimentos, 'procedimentosPorProfissional' => $procedimentosPorProfissional, 'dataSelecionada' => $dataSelecionada, 'mode' => 'create', 'statusOptions' => $statusOptions, 'statusPadraoId' => $statusPadraoId]);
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
    $procedimentosPorProfissional = montarProcedimentosPorProfissional($profissionais, $procedimentos, $profissionalModel);
    renderView('agenda/form', ['agendamento' => $agendamento, 'clientes' => $clientes, 'profissionais' => $profissionais, 'procedimentos' => $procedimentos, 'procedimentosPorProfissional' => $procedimentosPorProfissional, 'dataSelecionada' => $dataSelecionada, 'mode' => 'edit', 'statusOptions' => $statusOptions, 'statusPadraoId' => $statusPadraoId]);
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

    try {
        $pagamentos = $pagamentoService->listarPagamentosPorAgendamento((int)$agendamento['id']);
        $totalRecebido = $pagamentoService->totalRecebidoPorAgendamento((int)$agendamento['id']);
        $formasPagamento = $pagamentoService->listarFormasAtivas();
    } catch (Throwable $e) {
        $pagamentos = [];
        $totalRecebido = 0.0;
        $formasPagamento = [];
    }
    $saldoPendente = max(0.0, round((float)($agendamento['valor'] ?? 0) - $totalRecebido, 2));
    $financeiroStatus = montarStatusFinanceiroAgenda([$agendamento], $pagamentoModel);

    renderView('agenda/show', [
        'agendamento' => $agendamento,
        'canManage' => $canManage,
        'dataSelecionada' => $dataSelecionada,
        'pagamentos' => $pagamentos,
        'totalRecebido' => $totalRecebido,
        'saldoPendente' => $saldoPendente,
        'formasPagamento' => $formasPagamento,
        'financeiroStatus' => $financeiroStatus[(int)$agendamento['id']] ?? null,
    ]);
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
    'bloqueioDia' => $configuracaoService->verificarBloqueio($dataSelecionada, '00:00:00', '23:59:59'),
    'statusOptions' => $statusOptions,
    'statusIds' => $statusIdsAgenda,
    'financeiroStatus' => montarStatusFinanceiroAgenda($agendamentos, $pagamentoModel),
]);
