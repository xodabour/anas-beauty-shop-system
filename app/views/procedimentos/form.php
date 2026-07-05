<?php
$flashError = getFlash('error');
$procedimento = $procedimento ?? null;
$mode = $mode ?? 'create';
$categorias = $categorias ?? [];
$cores = ['#EC4899', '#F59E0B', '#10B981', '#3B82F6', '#8B5CF6', '#64748B'];
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Procedimentos</p>
        <h1 class="text-xl font-semibold"><?= $mode === 'edit' ? 'Editar procedimento' : 'Novo procedimento' ?></h1>
    </div>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)($procedimento['id'] ?? 0) ?>">

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Categoria</label>
            <select name="categoria_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                <option value="0">Selecione uma categoria</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int)$categoria['id'] ?>" <?= ((int)($procedimento['categoria_id'] ?? 0) === (int)$categoria['id']) ? 'selected' : '' ?>><?= htmlspecialchars($categoria['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nome</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($procedimento['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Descrição</label>
            <textarea name="descricao" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"><?= htmlspecialchars($procedimento['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Duração (minutos)</label>
                <input type="number" min="1" name="duracao_minutos" value="<?= htmlspecialchars((string)($procedimento['duracao_minutos'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Valor</label>
                <input type="text" name="valor" value="<?= htmlspecialchars((string)($procedimento['valor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Cor da agenda</label>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($cores as $cor): ?>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                        <input type="radio" name="cor_agenda" value="<?= $cor ?>" <?= (($procedimento['cor_agenda'] ?? '') === $cor || ($procedimento === null && $cor === '#EC4899')) ? 'checked' : '' ?>>
                        <span class="inline-block h-4 w-4 rounded-full" style="background-color: <?= $cor ?>;"></span>
                        <span><?= $cor ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="ativo" value="1" <?= (!empty($procedimento['ativo']) || $procedimento === null) ? 'checked' : '' ?>>
            Procedimento ativo
        </label>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p class="mb-2 text-sm font-semibold text-slate-700">Nova categoria</p>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input type="text" name="categoria_nome" placeholder="Nome da categoria" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                <input type="number" name="ordem" min="0" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200 sm:max-w-[120px]">
                <button type="submit" name="acao" value="categoria" formnovalidate class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-white">Criar categoria</button>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" name="acao" value="salvar" class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
            <a href="procedimentos.php" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Voltar</a>
        </div>
    </form>
</section>
