<?php
$notificacoes = $notificacoes ?? [];
$canManage = $canManage ?? false;
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm"><p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p><h1 class="mt-2 text-2xl font-semibold">Notificacoes</h1></div>
    <div class="grid grid-cols-2 gap-2 rounded-3xl border border-slate-200 bg-white p-2 text-sm font-semibold shadow-sm sm:grid-cols-4">
        <a href="configuracoes.php?tab=geral" class="rounded-2xl px-3 py-2 text-center text-slate-700">Geral</a>
        <a href="configuracoes.php?tab=horarios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Horarios</a>
        <a href="configuracoes.php?tab=feriados" class="rounded-2xl px-3 py-2 text-center text-slate-700">Feriados</a>
        <a href="configuracoes.php?tab=notificacoes" class="rounded-2xl bg-slate-900 px-3 py-2 text-center text-white">Notificacoes</a>
    </div>
    <?php if ($msg = getFlash('success')): ?><div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($msg = getFlash('error')): ?><div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?><input type="hidden" name="acao" value="notificacoes">
        <div class="space-y-3">
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="lembrar_cliente" value="1" <?= !empty($notificacoes['lembrar_cliente']) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>> Lembrar cliente</label>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="lembrar_profissional" value="1" <?= !empty($notificacoes['lembrar_profissional']) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>> Lembrar profissional</label>
            <label class="block text-sm text-slate-600">Horas antes <input <?= $canManage ? '' : 'readonly' ?> type="number" min="1" name="horas_antes" value="<?= (int)($notificacoes['horas_antes'] ?? 24) ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></label>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="email_ativo" value="1" <?= !empty($notificacoes['email_ativo']) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>> E-mail ativo</label>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="whatsapp_ativo" value="1" <?= !empty($notificacoes['whatsapp_ativo']) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>> WhatsApp ativo</label>
        </div>
        <?php if ($canManage): ?><button type="submit" class="mt-4 rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar notificacoes</button><?php endif; ?>
    </form>
</section>
