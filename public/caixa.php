<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/CaixaService.php';
require_once __DIR__ . '/../app/Services/LogService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirRole('Administrador');

$caixaService = new CaixaService($pdo);
$logService = new LogService($pdo);
$usuarioAtual = $authService->usuarioLogado();
$usuarioId = (int)($usuarioAtual['id'] ?? ($_SESSION['user_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: caixa.php');
        exit;
    }

    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'abrir') {
            $caixaId = $caixaService->abrirCaixa([
                'saldo_inicial' => trim($_POST['saldo_inicial'] ?? ''),
                'observacoes' => trim($_POST['observacoes'] ?? ''),
                'aberto_por' => $usuarioId,
            ]);
            $logService->registrar($usuarioAtual, 'Caixa', 'Abertura', 'caixas_diarios', $caixaId, 'Caixa diario aberto');
            setFlash('success', 'Caixa aberto com sucesso.');
        }

        if ($acao === 'reforco' || $acao === 'sangria') {
            $movimentacaoId = $caixaService->registrarMovimentacao([
                'caixa_id' => (int)($_POST['caixa_id'] ?? 0),
                'tipo' => $acao,
                'valor' => trim($_POST['valor'] ?? ''),
                'observacoes' => trim($_POST['observacoes'] ?? ''),
                'criado_por' => $usuarioId,
            ]);
            $logService->registrar($usuarioAtual, 'Caixa', ucfirst($acao), 'caixa_movimentacoes', $movimentacaoId, 'Movimentacao de caixa registrada');
            setFlash('success', 'Movimentacao registrada com sucesso.');
        }

        if ($acao === 'fechar') {
            $caixaId = (int)($_POST['caixa_id'] ?? 0);
            $caixaService->fecharCaixa([
                'caixa_id' => $caixaId,
                'saldo_final' => trim($_POST['saldo_final'] ?? ''),
                'observacoes' => trim($_POST['observacoes'] ?? ''),
                'fechado_por' => $usuarioId,
            ]);
            $logService->registrar($usuarioAtual, 'Caixa', 'Fechamento', 'caixas_diarios', $caixaId, 'Caixa diario fechado');
            setFlash('success', 'Caixa fechado com sucesso.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }

    header('Location: caixa.php');
    exit;
}

$caixa = $caixaService->caixaDoDia();
$resumo = $caixa ? $caixaService->resumo($caixa) : null;

renderView('caixa/index', [
    'caixa' => $caixa,
    'resumo' => $resumo,
], 'main');
