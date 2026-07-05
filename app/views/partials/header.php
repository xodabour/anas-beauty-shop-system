<?php
$userName = $_SESSION['user_nome'] ?? 'Usuario';
$canAccessSettings = !empty($_SESSION['user_permissions']) && in_array('configuracoes', $_SESSION['user_permissions'], true);
$canAccessLogs = ($_SESSION['user_role_nome'] ?? '') === 'Administrador';
?>
<header class="bg-slate-900 px-4 py-4 text-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between">
        <div>
            <p class="text-lg font-semibold"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-sm text-slate-300">Sistema interno</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="perfil.php" class="rounded-lg bg-white/10 px-3 py-2 text-sm transition hover:bg-white/20">Meu Perfil</a>
            <?php if ($canAccessSettings): ?>
                <a href="configuracoes.php" class="rounded-lg bg-white/10 px-3 py-2 text-sm transition hover:bg-white/20">Config.</a>
            <?php endif; ?>
            <?php if ($canAccessLogs): ?>
                <a href="logs.php" class="rounded-lg bg-white/10 px-3 py-2 text-sm transition hover:bg-white/20">Logs</a>
            <?php endif; ?>
            <span class="hidden text-sm text-slate-300 sm:block">Ol&aacute;, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit" class="rounded-lg bg-white/10 px-3 py-2 text-sm transition hover:bg-white/20">Sair</button>
            </form>
        </div>
    </div>
</header>
