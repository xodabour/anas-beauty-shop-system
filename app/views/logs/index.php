<?php
$logs = $logs ?? [];
$filters = $filters ?? [];
$usuarios = $usuarios ?? [];
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Auditoria</p>
        <h1 class="mt-2 text-2xl font-semibold">Logs do sistema</h1>
        <p class="mt-2 text-sm text-slate-300">Acompanhe as a&ccedil;&otilde;es importantes realizadas no sistema.</p>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="get" class="grid gap-3 md:grid-cols-6">
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">Usu&aacute;rio</span>
                <select name="usuario" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                    <option value="">Todos</option>
                    <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?= (int)$usuario['id'] ?>" <?= (string)($filters['usuario'] ?? '') === (string)$usuario['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($usuario['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">M&oacute;dulo</span>
                <input type="text" name="modulo" value="<?= htmlspecialchars((string)($filters['modulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">A&ccedil;&atilde;o</span>
                <input type="text" name="acao" value="<?= htmlspecialchars((string)($filters['acao'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">In&iacute;cio</span>
                <input type="date" name="data_inicio" value="<?= htmlspecialchars((string)($filters['data_inicio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">Fim</span>
                <input type="date" name="data_fim" value="<?= htmlspecialchars((string)($filters['data_fim'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">
                <span class="mb-1 block">&Uacute;ltimos dias</span>
                <input type="number" min="1" name="periodo" value="<?= htmlspecialchars((string)($filters['periodo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <div class="flex items-end gap-2 md:col-span-6">
                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
                <a href="logs.php" class="rounded-2xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Limpar</a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="hidden grid-cols-[1.2fr_1fr_1fr_1fr_0.5fr] border-b border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 md:grid">
            <div>Evento</div>
            <div>Usu&aacute;rio</div>
            <div>M&oacute;dulo</div>
            <div>Data</div>
            <div></div>
        </div>

        <?php if (empty($logs)): ?>
            <div class="p-4 text-sm text-slate-600">Nenhum log encontrado.</div>
        <?php else: ?>
            <div class="divide-y divide-slate-200">
                <?php foreach ($logs as $log): ?>
                    <a href="logs.php?action=show&id=<?= (int)($log['id'] ?? 0) ?>" class="block p-4 transition hover:bg-slate-50 md:grid md:grid-cols-[1.2fr_1fr_1fr_1fr_0.5fr] md:items-center">
                        <div>
                            <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars(trim(($log['acao'] ?? '') . ' - ' . ($log['entidade'] ?? ''), ' -'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($log['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="mt-2 text-sm text-slate-600 md:mt-0"><?= htmlspecialchars($log['usuario_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="mt-2 text-sm text-slate-600 md:mt-0"><?= htmlspecialchars($log['modulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="mt-2 text-sm text-slate-600 md:mt-0"><?= htmlspecialchars($log['criado_em'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="mt-3 text-sm font-semibold text-pink-600 md:mt-0">Ver</div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
