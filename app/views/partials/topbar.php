<?php
$userName = $_SESSION['user_nome'] ?? 'Usuario';
$roleNome = $_SESSION['user_role_nome'] ?? 'Usuario';
?>
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mt-0.5 truncate text-xs text-slate-500"><?= htmlspecialchars($roleNome, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="flex items-center gap-2">
            <a href="perfil.php" class="rounded-2xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:text-slate-950">Meu Perfil</a>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit" class="rounded-2xl bg-slate-950 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">Sair</button>
            </form>
        </div>
    </div>
</header>
