<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/flash.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Configuracao.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/UploadService.php';
require_once __DIR__ . '/../app/Services/LogService.php';
require_once __DIR__ . '/../app/Services/ConfiguracaoService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->exigirPermissao('configuracoes');

$configuracaoModel = new Configuracao($pdo);
$configuracaoService = new ConfiguracaoService($pdo);
$uploadService = new UploadService($pdo);
$logService = new LogService($pdo);
$canManage = $authService->possuiRole('Administrador');
$tab = $_GET['tab'] ?? 'geral';
$tabsPermitidas = ['geral', 'horarios', 'feriados', 'notificacoes'];
if (!in_array($tab, $tabsPermitidas, true)) {
    $tab = 'geral';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sessao expirada. Tente novamente.');
        header('Location: configuracoes.php?tab=' . urlencode($tab));
        exit;
    }

    if (!$canManage) {
        setFlash('error', 'Voce nao tem permissao para alterar configuracoes.');
        header('Location: configuracoes.php?tab=' . urlencode($tab));
        exit;
    }

    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'logo' && isset($_FILES['logo'])) {
            $configuracao = $configuracaoModel->findPrimeira();
            $arquivo = $uploadService->salvarArquivo($_FILES['logo'], 'logo', 'configuracoes', (int)($configuracao['id'] ?? 0), (int)($_SESSION['user_id'] ?? 0));
            if ($configuracao) {
                $configuracaoModel->atualizarLogo((int)$configuracao['id'], $arquivo['caminho']);
            }
            $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo enviado', 'configuracoes', (int)($configuracao['id'] ?? 0), 'Logotipo enviado');
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'configuracoes', (int)($configuracao['id'] ?? 0), 'Logotipo alterado');
            setFlash('success', 'Logotipo enviado com sucesso.');
        }

        if ($acao === 'geral') {
            $configuracaoService->atualizarConfiguracoes('geral', $_POST);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'configuracoes', null, 'Configuracoes gerais alteradas');
            setFlash('success', 'Configuracoes gerais atualizadas.');
        }

        if ($acao === 'horarios') {
            $configuracaoService->atualizarConfiguracoes('horarios', $_POST);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'configuracoes_horarios', null, 'Horarios de expediente alterados');
            setFlash('success', 'Horarios atualizados.');
        }

        if ($acao === 'notificacoes') {
            $configuracaoService->atualizarConfiguracoes('notificacoes', $_POST);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'notificacoes_config', null, 'Configuracoes de notificacao alteradas');
            setFlash('success', 'Notificacoes atualizadas.');
        }

        if ($acao === 'feriado_salvar') {
            $feriadoId = (int)($_POST['id'] ?? 0);
            if ($feriadoId > 0) {
                $configuracaoService->atualizarFeriado($feriadoId, $_POST);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'feriados', $feriadoId, 'Feriado alterado');
            } else {
                $feriadoId = $configuracaoService->criarFeriado($_POST);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Cadastro', 'feriados', $feriadoId, 'Feriado cadastrado');
            }
            setFlash('success', 'Feriado salvo.');
        }

        if ($acao === 'feriado_remover') {
            $feriadoId = (int)($_POST['id'] ?? 0);
            $configuracaoService->removerFeriado($feriadoId);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Remocao', 'feriados', $feriadoId, 'Feriado removido');
            setFlash('success', 'Feriado removido.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }

    header('Location: configuracoes.php?tab=' . urlencode($tab));
    exit;
}

$configuracoes = $configuracaoService->carregarConfiguracoes();
$view = match ($tab) {
    'horarios' => 'configuracoes/horarios',
    'feriados' => 'configuracoes/feriados',
    'notificacoes' => 'configuracoes/notificacoes',
    default => 'configuracoes/index',
};

renderView($view, [
    'tab' => $tab,
    'configuracoes' => $configuracoes,
    'configuracao' => $configuracoes['geral'],
    'horarios' => $configuracoes['horarios'],
    'feriados' => $configuracoes['feriados'],
    'notificacoes' => $configuracoes['notificacoes'],
    'canManage' => $canManage,
], 'main');
