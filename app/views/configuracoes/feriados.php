<?php
$feriados = $feriados ?? [];
$canManage = $canManage ?? false;
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm"><p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p><h1 class="mt-2 text-2xl font-semibold">Feriados</h1></div>
    <div class="grid grid-cols-2 gap-2 rounded-3xl border border-slate-200 bg-white p-2 text-sm font-semibold shadow-sm sm:grid-cols-5">
        <a href="configuracoes.php?tab=geral" class="rounded-2xl px-3 py-2 text-center text-slate-700">Geral</a>
        <a href="configuracoes.php?tab=horarios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Horarios</a>
        <a href="configuracoes.php?tab=bloqueios" class="rounded-2xl bg-slate-900 px-3 py-2 text-center text-white">Bloqueios</a>
        <a href="configuracoes.php?tab=regras" class="rounded-2xl px-3 py-2 text-center text-slate-700">Regras</a>
        <a href="configuracoes.php?tab=notificacoes" class="rounded-2xl px-3 py-2 text-center text-slate-700">Notificacoes</a>
    </div>
    <?php if ($msg = getFlash('success')): ?><div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($msg = getFlash('error')): ?><div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($canManage): ?>
        <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <?= csrfField() ?><input type="hidden" name="acao" value="feriado_salvar">
            <div class="grid gap-3 sm:grid-cols-[1fr_2fr_auto]">
                <input type="date" name="data" required class="rounded-2xl border border-slate-200 px-3 py-2">
                <input type="text" name="descricao" required placeholder="Descricao" class="rounded-2xl border border-slate-200 px-3 py-2">
                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="recorrente" value="1"> Recorrente</label>
            </div>
            <button type="submit" class="mt-3 rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Adicionar feriado</button>
        </form>
    <?php endif; ?>
    <div class="space-y-3">
        <?php foreach ($feriados as $feriado): ?>
            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="font-semibold text-slate-800"><?= htmlspecialchars($feriado['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></p><p class="text-sm text-slate-500"><?= htmlspecialchars($feriado['data'] ?? '', ENT_QUOTES, 'UTF-8') ?> <?= !empty($feriado['recorrente']) ? ' recorrente' : '' ?></p></div>
                    <?php if ($canManage): ?>
                        <form method="post" onsubmit="return confirm('Remover este feriado?');">
                            <?= csrfField() ?><input type="hidden" name="acao" value="feriado_remover"><input type="hidden" name="id" value="<?= (int)$feriado['id'] ?>">
                            <button type="submit" class="rounded-2xl bg-rose-600 px-3 py-2 text-sm font-semibold text-white">Remover</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($feriados)): ?><div class="rounded-3xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-600">Nenhum feriado cadastrado.</div><?php endif; ?>
    </div>
</section>
