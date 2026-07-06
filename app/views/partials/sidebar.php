<?php
$permissions = $_SESSION['user_permissions'] ?? [];
$roleNome = $_SESSION['user_role_nome'] ?? '';
$currentPage = basename(parse_url($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php', PHP_URL_PATH) ?: 'dashboard.php');
$isAdmin = $roleNome === 'Administrador';

$navItems = [
    [
        'label' => 'Dashboard',
        'href' => 'dashboard.php',
        'page' => 'dashboard.php',
        'show' => true,
        'icon' => 'D',
    ],
    [
        'label' => 'Agenda',
        'href' => 'agenda.php',
        'page' => 'agenda.php',
        'show' => in_array('agenda', $permissions, true) || in_array('minha_agenda', $permissions, true),
        'icon' => 'A',
    ],
    [
        'label' => 'Clientes',
        'href' => 'clientes.php',
        'page' => 'clientes.php',
        'show' => in_array('clientes', $permissions, true) || in_array('meus_clientes', $permissions, true),
        'icon' => 'C',
    ],
    [
        'label' => 'Profissionais',
        'href' => 'profissionais.php',
        'page' => 'profissionais.php',
        'show' => in_array('profissionais', $permissions, true),
        'icon' => 'P',
    ],
    [
        'label' => 'Procedimentos',
        'href' => 'procedimentos.php',
        'page' => 'procedimentos.php',
        'show' => in_array('procedimentos', $permissions, true),
        'icon' => 'S',
    ],
    [
        'label' => 'Caixa',
        'href' => 'caixa.php',
        'page' => 'caixa.php',
        'show' => $isAdmin,
        'icon' => '$',
    ],
    [
        'label' => 'Configuracoes',
        'href' => 'configuracoes.php',
        'page' => 'configuracoes.php',
        'show' => in_array('configuracoes', $permissions, true),
        'icon' => 'G',
    ],
    [
        'label' => 'Logs',
        'href' => 'logs.php',
        'page' => 'logs.php',
        'show' => $isAdmin,
        'icon' => 'L',
    ],
    [
        'label' => 'Meu Perfil',
        'href' => 'perfil.php',
        'page' => 'perfil.php',
        'show' => true,
        'icon' => 'U',
    ],
];
?>
<aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-40 lg:flex lg:w-72 lg:flex-col lg:border-r lg:border-slate-200 lg:bg-white">
    <div class="flex h-20 items-center border-b border-slate-200 px-6">
        <a href="dashboard.php" class="min-w-0">
            <p class="truncate text-lg font-semibold text-slate-950"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mt-1 text-xs font-medium uppercase tracking-wide text-pink-600">Sistema interno</p>
        </a>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-5">
        <?php foreach ($navItems as $item): ?>
            <?php if (!$item['show']) {
                continue;
            } ?>
            <?php $active = $currentPage === $item['page']; ?>
            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>" class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition <?= $active ? 'bg-slate-950 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' ?>">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-xs font-bold <?= $active ? 'bg-white text-slate-950' : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:text-pink-600' ?>">
                    <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-slate-200 p-4">
        <form method="post" action="logout.php">
            <?= csrfField() ?>
            <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-rose-50 hover:text-rose-700">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold">X</span>
                <span>Sair</span>
            </button>
        </form>
    </div>
</aside>
