<?php
$log = $log ?? null;
?>
<section class="space-y-4 pb-24">
    <div class="flex items-center justify-between gap-3">
        <div>
            <p class="text-sm font-medium uppercase tracking-wide text-pink-600">Auditoria</p>
            <h1 class="text-2xl font-semibold text-slate-900">Detalhes do log</h1>
        </div>
        <a href="logs.php" class="rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm">Voltar</a>
    </div>

    <?php if (!$log): ?>
        <div class="rounded-3xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
            Log n&atilde;o encontrado.
        </div>
    <?php else: ?>
        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="border-b border-slate-200 pb-4">
                <p class="text-sm text-slate-500">Evento</p>
                <h2 class="mt-1 text-xl font-semibold text-slate-900">
                    <?= htmlspecialchars($log['acao'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <p class="mt-2 text-sm text-slate-600"><?= htmlspecialchars($log['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <dl class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Usu&aacute;rio</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($log['usuario_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">M&oacute;dulo</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($log['modulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Entidade</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($log['entidade'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">ID da entidade</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars((string)($log['entidade_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">IP</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($log['ip'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Data</dt>
                    <dd class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($log['criado_em'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">User-Agent</dt>
                    <dd class="mt-1 break-words text-sm text-slate-900"><?= htmlspecialchars($log['user_agent'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
            </dl>
        </div>
    <?php endif; ?>
</section>
