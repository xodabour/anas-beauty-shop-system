<?php
$regras = $regras ?? [];
$canManage = $canManage ?? false;
$readonly = $canManage ? '' : 'readonly';
$disabled = $canManage ? '' : 'disabled';
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p>
        <h1 class="mt-2 text-2xl font-semibold">Regras da agenda</h1>
    </div>
    <div class="grid grid-cols-2 gap-2 rounded-3xl border border-slate-200 bg-white p-2 text-sm font-semibold shadow-sm sm:grid-cols-5">
        <a href="configuracoes.php?tab=geral" class="rounded-2xl px-3 py-2 text-center text-slate-700">Geral</a>
        <a href="configuracoes.php?tab=horarios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Horarios</a>
        <a href="configuracoes.php?tab=bloqueios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Bloqueios</a>
        <a href="configuracoes.php?tab=regras" class="rounded-2xl bg-slate-900 px-3 py-2 text-center text-white">Regras</a>
        <a href="configuracoes.php?tab=notificacoes" class="rounded-2xl px-3 py-2 text-center text-slate-700">Notificacoes</a>
    </div>
    <?php if ($msg = getFlash('success')): ?><div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($msg = getFlash('error')): ?><div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?>
        <input type="hidden" name="acao" value="regras">
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="text-sm text-slate-600">Tempo minimo entre atendimentos (min)
                <input <?= $readonly ?> type="number" min="0" name="tempo_minimo_atendimentos" value="<?= (int)($regras['tempo_minimo_atendimentos'] ?? 0) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">Tempo de limpeza (min)
                <input <?= $readonly ?> type="number" min="0" name="tempo_limpeza" value="<?= (int)($regras['tempo_limpeza'] ?? 0) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">Antecedencia minima (horas)
                <input <?= $readonly ?> type="number" min="0" name="antecedencia_minima_horas" value="<?= (int)($regras['antecedencia_minima_horas'] ?? 0) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">Antecedencia maxima (dias)
                <input <?= $readonly ?> type="number" min="1" name="antecedencia_maxima_dias" value="<?= (int)($regras['antecedencia_maxima_dias'] ?? 90) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">Intervalo padrao (min)
                <input <?= $readonly ?> type="number" min="5" name="intervalo_padrao" value="<?= (int)($regras['intervalo_padrao'] ?? 30) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="text-sm text-slate-600">Duracao padrao (min)
                <input <?= $readonly ?> type="number" min="5" name="duracao_padrao" value="<?= (int)($regras['duracao_padrao'] ?? 60) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
            </label>
            <label class="flex items-center gap-2 rounded-2xl border border-slate-200 p-3 text-sm text-slate-700">
                <input <?= $disabled ?> type="checkbox" name="permitir_encaixe" value="1" <?= !empty($regras['permitir_encaixe']) ? 'checked' : '' ?>>
                Permitir encaixe
            </label>
            <label class="flex items-center gap-2 rounded-2xl border border-slate-200 p-3 text-sm text-slate-700">
                <input <?= $disabled ?> type="checkbox" name="permitir_sobrepostos" value="1" <?= !empty($regras['permitir_sobrepostos']) ? 'checked' : '' ?>>
                Permitir horarios sobrepostos
            </label>
        </div>
        <?php if ($canManage): ?><button type="submit" class="mt-4 rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar regras</button><?php endif; ?>
    </form>
</section>
