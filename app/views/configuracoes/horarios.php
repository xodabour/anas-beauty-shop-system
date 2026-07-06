<?php
$horarios = $horarios ?? [];
$canManage = $canManage ?? false;
$dias = ['Domingo', 'Segunda', 'Terca', 'Quarta', 'Quinta', 'Sexta', 'Sabado'];
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p>
        <h1 class="mt-2 text-2xl font-semibold">Horarios</h1>
    </div>
    <div class="grid grid-cols-2 gap-2 rounded-3xl border border-slate-200 bg-white p-2 text-sm font-semibold shadow-sm sm:grid-cols-5">
        <a href="configuracoes.php?tab=geral" class="rounded-2xl px-3 py-2 text-center text-slate-700">Geral</a>
        <a href="configuracoes.php?tab=horarios" class="rounded-2xl bg-slate-900 px-3 py-2 text-center text-white">Horarios</a>
        <a href="configuracoes.php?tab=bloqueios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Bloqueios</a>
        <a href="configuracoes.php?tab=regras" class="rounded-2xl px-3 py-2 text-center text-slate-700">Regras</a>
        <a href="configuracoes.php?tab=notificacoes" class="rounded-2xl px-3 py-2 text-center text-slate-700">Notificacoes</a>
    </div>
    <?php if ($msg = getFlash('success')): ?><div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($msg = getFlash('error')): ?><div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" class="space-y-3">
        <?= csrfField() ?>
        <input type="hidden" name="acao" value="horarios">
        <?php foreach ($dias as $dia => $nome): ?>
            <?php $horario = $horarios[$dia] ?? []; ?>
            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-semibold text-slate-800"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></h2>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="horarios[<?= $dia ?>][aberto]" value="1" <?= !empty($horario['aberto']) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>>
                        Aberto
                    </label>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <label class="text-sm text-slate-600">Inicio <input <?= $canManage ? '' : 'readonly' ?> type="time" name="horarios[<?= $dia ?>][hora_inicio]" value="<?= htmlspecialchars(substr((string)($horario['hora_inicio'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                    <label class="text-sm text-slate-600">Fim <input <?= $canManage ? '' : 'readonly' ?> type="time" name="horarios[<?= $dia ?>][hora_fim]" value="<?= htmlspecialchars(substr((string)($horario['hora_fim'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                    <label class="text-sm text-slate-600">Intervalo <input <?= $canManage ? '' : 'readonly' ?> type="number" min="5" name="horarios[<?= $dia ?>][intervalo_agendamentos]" value="<?= (int)($horario['intervalo_agendamentos'] ?? 30) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                    <label class="text-sm text-slate-600">Almoco inicio <input <?= $canManage ? '' : 'readonly' ?> type="time" name="horarios[<?= $dia ?>][almoco_inicio]" value="<?= htmlspecialchars(substr((string)($horario['almoco_inicio'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                    <label class="text-sm text-slate-600">Almoco fim <input <?= $canManage ? '' : 'readonly' ?> type="time" name="horarios[<?= $dia ?>][almoco_fim]" value="<?= htmlspecialchars(substr((string)($horario['almoco_fim'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                    <label class="text-sm text-slate-600">Limpeza (min) <input <?= $canManage ? '' : 'readonly' ?> type="number" min="0" name="horarios[<?= $dia ?>][tempo_limpeza]" value="<?= (int)($horario['tempo_limpeza'] ?? 0) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if ($canManage): ?><button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar horarios</button><?php endif; ?>
    </form>
</section>
