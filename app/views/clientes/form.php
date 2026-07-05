<?php
$flashError = getFlash('error');
$cliente = $cliente ?? null;
$mode = $mode ?? 'create';
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Clientes</p>
        <h1 class="text-xl font-semibold"><?= $mode === 'edit' ? 'Editar cliente' : 'Novo cliente' ?></h1>
    </div>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)($cliente['id'] ?? 0) ?>">

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nome</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($cliente['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Telefone</label>
                <input type="text" name="telefone" value="<?= htmlspecialchars($cliente['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">WhatsApp</label>
                <input type="text" name="whatsapp" value="<?= htmlspecialchars($cliente['whatsapp'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Instagram</label>
            <input type="text" name="instagram" value="<?= htmlspecialchars($cliente['instagram'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Aniversário</label>
            <input type="date" name="aniversario" value="<?= htmlspecialchars($cliente['aniversario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Observações</label>
            <textarea name="observacoes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"><?= htmlspecialchars($cliente['observacoes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="ativo" value="1" <?= (!empty($cliente['ativo']) || $cliente === null) ? 'checked' : '' ?>>
            Cliente ativo
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
            <a href="clientes.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Voltar</a>
        </div>
    </form>
</section>
