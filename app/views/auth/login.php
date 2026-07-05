<?php
$flashError = getFlash('error');
?>
<div class="w-full max-w-sm">
    <div class="rounded-3xl bg-white p-6 shadow-lg">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-semibold text-slate-800"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="mt-1 text-sm text-slate-500">Sistema interno</p>
        </div>

        <?php if ($flashError): ?>
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
                <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrfField() ?>
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">E-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>

            <div>
                <label for="senha" class="mb-1 block text-sm font-medium text-slate-700">Senha</label>
                <input type="password" id="senha" name="senha" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>

            <button type="submit" class="w-full rounded-lg bg-pink-600 px-4 py-2.5 font-medium text-white transition hover:bg-pink-700">
                Entrar
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            Usuário de exemplo: ana@beautyshop.com / 123456
        </p>
    </div>
</div>
