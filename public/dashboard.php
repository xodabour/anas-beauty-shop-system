<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Dashboard.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/ConfiguracaoService.php';

requireLogin();

function obterStatusCaixaHoje(PDO $pdo): ?string
{
    try {
        $tabela = $pdo->prepare(
            'SELECT 1
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :nome
             LIMIT 1'
        );
        $tabela->execute(['nome' => 'caixas_diarios']);
        if (!$tabela->fetch()) {
            return null;
        }

        $stmt = $pdo->prepare('SELECT status FROM caixas_diarios WHERE data_caixa = CURDATE() LIMIT 1');
        $stmt->execute();
        $caixa = $stmt->fetch();

        return $caixa ? (string)($caixa['status'] ?? '') : 'nao_aberto';
    } catch (Throwable $e) {
        return null;
    }
}

$authService = new AuthService($pdo);
$authService->usuarioLogado();
$authService->exigirPermissao('dashboard');

$dashboardModel = new Dashboard($pdo);
$configuracaoService = new ConfiguracaoService($pdo);
$kpisHoje = $dashboardModel->getKpisHoje();
$kpisSemana = $dashboardModel->getKpisSemana();
$kpisMes = $dashboardModel->getKpisMes();
$proximosAtendimentos = $dashboardModel->getProximosAtendimentos();
$alertas = $dashboardModel->getAlertas();
$resumoSistema = $configuracaoService->resumoSistema();
$caixaStatusHoje = $authService->possuiRole('Administrador') ? obterStatusCaixaHoje($pdo) : null;

renderView('dashboard/index', [
    'kpisHoje' => $kpisHoje,
    'kpisSemana' => $kpisSemana,
    'kpisMes' => $kpisMes,
    'proximosAtendimentos' => $proximosAtendimentos,
    'alertas' => $alertas,
    'resumoSistema' => $resumoSistema,
    'caixaStatusHoje' => $caixaStatusHoje,
], 'main');
