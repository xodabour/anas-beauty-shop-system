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
$tabsPermitidas = ['geral', 'horarios', 'bloqueios', 'regras', 'notificacoes'];
if ($tab === 'feriados') {
    $tab = 'bloqueios';
}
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
        if ($acao === 'arquivo_visual') {
            $campo = $_POST['campo'] ?? '';
            $camposPermitidos = ['logo', 'favicon', 'logo_horizontal', 'logo_quadrada'];
            if (!in_array($campo, $camposPermitidos, true) || empty($_FILES[$campo])) {
                throw new RuntimeException('Arquivo de identidade visual invalido.');
            }

            $configuracao = $configuracaoModel->findPrimeira();
            $arquivo = $uploadService->salvarArquivo($_FILES[$campo], 'logo', 'configuracoes', (int)($configuracao['id'] ?? 0), (int)($_SESSION['user_id'] ?? 0));
            if ($configuracao) {
                $configuracaoModel->atualizarArquivo((int)$configuracao['id'], $campo, $arquivo['caminho']);
            }
            $logService->registrar($_SESSION['user_data'] ?? null, 'Uploads', 'Arquivo enviado', 'configuracoes', (int)($configuracao['id'] ?? 0), 'Arquivo visual enviado: ' . $campo);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'configuracoes', (int)($configuracao['id'] ?? 0), 'Identidade visual alterada: ' . $campo);
            setFlash('success', 'Arquivo enviado com sucesso.');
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

        if ($acao === 'regras') {
            $configuracaoService->atualizarConfiguracoes('regras', $_POST);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'configuracoes', null, 'Regras da agenda alteradas');
            setFlash('success', 'Regras da agenda atualizadas.');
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

        if ($acao === 'bloqueio_salvar') {
            $bloqueioId = (int)($_POST['id'] ?? 0);
            if ($bloqueioId > 0) {
                $configuracaoService->atualizarBloqueio($bloqueioId, $_POST);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Alteracao', 'agenda_bloqueios', $bloqueioId, 'Bloqueio de agenda alterado');
            } else {
                $bloqueioId = $configuracaoService->criarBloqueio($_POST);
                $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Cadastro', 'agenda_bloqueios', $bloqueioId, 'Bloqueio de agenda cadastrado');
            }
            setFlash('success', 'Bloqueio salvo.');
        }

        if ($acao === 'bloqueio_remover') {
            $bloqueioId = (int)($_POST['id'] ?? 0);
            $configuracaoService->removerBloqueio($bloqueioId);
            $logService->registrar($_SESSION['user_data'] ?? null, 'Configuracoes', 'Remocao', 'agenda_bloqueios', $bloqueioId, 'Bloqueio de agenda removido');
            setFlash('success', 'Bloqueio removido.');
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
    'bloqueios' => 'configuracoes/bloqueios',
    'regras' => 'configuracoes/regras',
    'notificacoes' => 'configuracoes/notificacoes',
    default => 'configuracoes/index',
};

renderView($view, [
    'tab' => $tab,
    'configuracoes' => $configuracoes,
    'configuracao' => $configuracoes['geral'],
    'horarios' => $configuracoes['horarios'],
    'feriados' => $configuracoes['feriados'],
    'bloqueios' => $configuracoes['bloqueios'],
    'profissionais' => $configuracoes['profissionais'],
    'regras' => $configuracoes['regras'],
    'notificacoes' => $configuracoes['notificacoes'],
    'canManage' => $canManage,
], 'main');
