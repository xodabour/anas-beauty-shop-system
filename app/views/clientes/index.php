<?php
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
$canManage = $canManage ?? false;
$paginaAtual = max(1, (int)($paginaAtual ?? 1));
$totalPaginas = max(1, (int)($totalPaginas ?? 1));
$totalClientes = max(0, (int)($totalClientes ?? count($clientes ?? [])));
$clientesPorPagina = max(1, (int)($clientesPorPagina ?? 20));
$queryBase = [];

if (($search ?? '') !== '') {
    $queryBase['q'] = $search;
}
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Clientes</p>
                <h1 class="text-xl font-semibold">Gerencie seus clientes</h1>
            </div>
            <?php if ($canManage): ?>
                <a href="clientes.php?action=new" class="rounded-lg bg-pink-500 px-3 py-2 text-sm font-medium text-white">Novo</a>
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
        <label class="mb-2 block text-sm font-medium text-slate-700">Buscar cliente</label>
        <div class="flex gap-2">
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Nome ou telefone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-white">Buscar</button>
        </div>
    </form>

    <div class="text-sm text-slate-600">
        <?= (int)$totalClientes ?> cliente<?= $totalClientes === 1 ? '' : 's' ?> encontrado<?= $totalClientes === 1 ? '' : 's' ?>
    </div>

    <div class="space-y-3">
        <?php if (empty($clientes)): ?>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600 shadow-sm">
                Nenhum cliente encontrado.
            </div>
        <?php else: ?>
            <?php foreach ($clientes as $cliente): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-800"><?= htmlspecialchars($cliente['nome'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="mt-1 text-sm text-slate-600"><?= htmlspecialchars($cliente['telefone'] ?: 'Sem telefone', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <?php if (!empty($cliente['ativo'])): ?>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Ativo</span>
                        <?php else: ?>
                            <span class="rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">Inativo</span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="clientes.php?action=show&id=<?= (int)$cliente['id'] ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">Detalhes</a>
                        <?php if ($canManage): ?>
                            <a href="clientes.php?action=edit&id=<?= (int)$cliente['id'] ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
                            <form method="post" class="inline" onsubmit="return confirm('Deseja alterar o status deste cliente?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="acao" value="toggle">
                                <input type="hidden" name="toggle" value="<?= (int)$cliente['id'] ?>">
                                <button type="submit" class="rounded-lg bg-amber-500 px-3 py-2 text-sm text-white"><?= !empty($cliente['ativo']) ? 'Desativar' : 'Reativar' ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalPaginas > 1): ?>
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white p-3 text-sm shadow-sm">
            <span class="text-slate-600">
                Página <?= (int)$paginaAtual ?> de <?= (int)$totalPaginas ?>
            </span>
            <div class="flex gap-2">
                <?php if ($paginaAtual > 1): ?>
                    <?php $queryAnterior = array_merge($queryBase, ['page' => $paginaAtual - 1]); ?>
                    <a href="clientes.php?<?= htmlspecialchars(http_build_query($queryAnterior), ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700">Anterior</a>
                <?php endif; ?>

                <?php if ($paginaAtual < $totalPaginas): ?>
                    <?php $queryProxima = array_merge($queryBase, ['page' => $paginaAtual + 1]); ?>
                    <a href="clientes.php?<?= htmlspecialchars(http_build_query($queryProxima), ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-white">Próxima</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
