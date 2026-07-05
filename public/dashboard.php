<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/view.php';
require_once __DIR__ . '/../app/Models/Dashboard.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

requireLogin();

$authService = new AuthService($pdo);
$authService->usuarioLogado();
$authService->exigirPermissao('dashboard');

$dashboardModel = new Dashboard($pdo);
$kpisHoje = $dashboardModel->getKpisHoje();
$kpisSemana = $dashboardModel->getKpisSemana();
$kpisMes = $dashboardModel->getKpisMes();
$proximosAtendimentos = $dashboardModel->getProximosAtendimentos();
$alertas = $dashboardModel->getAlertas();

renderView('dashboard/index', [
    'kpisHoje' => $kpisHoje,
    'kpisSemana' => $kpisSemana,
    'kpisMes' => $kpisMes,
    'proximosAtendimentos' => $proximosAtendimentos,
    'alertas' => $alertas,
], 'main');
