<?php
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
$canManage = $canManage ?? false;
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Procedimentos</p>
                <h1 class="text-xl font-semibold">Gerencie procedimentos e categorias</h1>
            </div>
            <?php if ($canManage): ?>
                <a href="procedimentos.php?action=new" class="rounded-lg bg-pink-500 px-3 py-2 text-sm font-medium text-white">Novo</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="get" class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <label class="mb-2 block text-sm font-medium text-slate-700">Buscar procedimento</label>
        <div class="flex gap-2">
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Nome, descrição ou categoria" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-white">Buscar</button>
        </div>
    </form>

    <?php if ($canManage): ?>
        <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-pink-500">Procedimentos</p>
                    <h2 class="text-base font-semibold text-slate-800">Categorias</h2>
                </div>
                <span class="text-sm text-slate-500"><?= count($categorias) ?> cadastrada<?= count($categorias) === 1 ? '' : 's' ?></span>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-slate-700">Categorias existentes</h3>
                <div class="mt-3 grid gap-3 lg:grid-cols-2">
                    <?php foreach ($categorias as $categoria): ?>
                        <form method="post" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <?= csrfField() ?>
                            <input type="hidden" name="categoria_id" value="<?= (int)$categoria['id'] ?>">

                            <div class="mb-3 flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($categoria['nome'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="mt-1 text-xs text-slate-500">Ordem <?= (int)($categoria['ordem'] ?? 0) ?></p>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium <?= !empty($categoria['ativo']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' ?>">
                                    <?= !empty($categoria['ativo']) ? 'Ativa' : 'Inativa' ?>
                                </span>
                            </div>

                            <div class="grid gap-2 sm:grid-cols-[1fr_96px]">
                                <label class="block text-xs font-medium text-slate-600">
                                    Nome
                                    <input type="text" name="categoria_nome" value="<?= htmlspecialchars($categoria['nome'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Ordem
                                    <input type="number" name="ordem" min="0" value="<?= (int)($categoria['ordem'] ?? 0) ?>" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                                </label>
                            </div>

                            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="ativo" value="1" <?= !empty($categoria['ativo']) ? 'checked' : '' ?>>
                                    Ativa
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" name="acao" value="categoria_editar" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Salvar</button>
                                    <button type="submit" name="acao" value="categoria_toggle" class="rounded-lg bg-amber-500 px-3 py-2 text-sm text-white"><?= !empty($categoria['ativo']) ? 'Desativar' : 'Reativar' ?></button>
                                </div>
                            </div>
                        </form>
                    <?php endforeach; ?>
                    <?php if (empty($categorias)): ?>
                        <div class="rounded-xl border border-dashed border-slate-300 p-3 text-sm text-slate-600">Nenhuma categoria cadastrada.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-semibold text-slate-700">Nova categoria</h3>
                <form method="post" class="mt-3 grid gap-2 rounded-xl border border-pink-100 bg-pink-50 p-3 sm:grid-cols-[1fr_110px_auto]">
                    <?= csrfField() ?>
                    <input type="text" name="categoria_nome" placeholder="Nome da categoria" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                    <input type="number" name="ordem" min="0" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                    <button type="submit" name="acao" value="categoria" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-white">Criar categoria</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="space-y-3">
        <?php if (empty($procedimentos)): ?>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600 shadow-sm">
                Nenhum procedimento encontrado.
            </div>
        <?php else: ?>
            <?php foreach ($procedimentos as $procedimento): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-800"><?= htmlspecialchars($procedimento['nome'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="mt-1 text-sm text-slate-600"><?= htmlspecialchars($procedimento['categoria_nome'] ?? 'Sem categoria', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Ativo</span>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="procedimentos.php?action=show&id=<?= (int)$procedimento['id'] ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">Detalhes</a>
                        <?php if ($canManage): ?>
                            <a href="procedimentos.php?action=edit&id=<?= (int)$procedimento['id'] ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
                            <form method="post" class="inline" onsubmit="return confirm('Deseja desativar este procedimento?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="acao" value="toggle">
                                <input type="hidden" name="toggle" value="<?= (int)$procedimento['id'] ?>">
                                <button type="submit" class="rounded-lg bg-amber-500 px-3 py-2 text-sm text-white">Desativar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
