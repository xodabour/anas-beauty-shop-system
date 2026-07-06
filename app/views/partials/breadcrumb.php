<?php
$currentPage = basename(parse_url($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php', PHP_URL_PATH) ?: 'dashboard.php');
$pageLabels = [
    'dashboard.php' => 'Dashboard',
    'agenda.php' => 'Agenda',
    'clientes.php' => 'Clientes',
    'profissionais.php' => 'Profissionais',
    'procedimentos.php' => 'Procedimentos',
    'caixa.php' => 'Caixa',
    'configuracoes.php' => 'Configuracoes',
    'logs.php' => 'Logs',
    'perfil.php' => 'Meu Perfil',
];
$currentLabel = $pageLabels[$currentPage] ?? 'Pagina atual';
?>
<nav class="mb-5 flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
    <?php if ($currentPage === 'dashboard.php'): ?>
        <span class="font-semibold text-slate-900">Dashboard</span>
    <?php else: ?>
        <a href="dashboard.php" class="font-semibold text-slate-600 transition hover:text-slate-950">Dashboard</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-900"><?= htmlspecialchars($currentLabel, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
</nav>
