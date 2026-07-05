<?php
$flashError = getFlash('error');
$profissional = $profissional ?? null;
$mode = $mode ?? 'create';
$cores = ['#EC4899', '#F59E0B', '#10B981', '#3B82F6', '#8B5CF6', '#64748B'];
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Profissionais</p>
        <h1 class="text-xl font-semibold"><?= $mode === 'edit' ? 'Editar profissional' : 'Novo profissional' ?></h1>
    </div>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)($profissional['id'] ?? 0) ?>">

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nome</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($profissional['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Telefone</label>
                <input type="text" name="telefone" value="<?= htmlspecialchars($profissional['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">E-mail</label>
                <input type="email" name="email" value="<?= htmlspecialchars($profissional['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Cor da agenda</label>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($cores as $cor): ?>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                        <input type="radio" name="cor_agenda" value="<?= $cor ?>" <?= (($profissional['cor_agenda'] ?? '') === $cor || ($profissional === null && $cor === '#EC4899')) ? 'checked' : '' ?>>
                        <span class="inline-block h-4 w-4 rounded-full" style="background-color: <?= $cor ?>;"></span>
                        <span><?= $cor ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="ativo" value="1" <?= (!empty($profissional['ativo']) || $profissional === null) ? 'checked' : '' ?>>
            Profissional ativo
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
            <a href="profissionais.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Voltar</a>
        </div>
    </form>
</section>
