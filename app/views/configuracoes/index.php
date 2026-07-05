<?php
$configuracao = $configuracao ?? [];
$canManage = $canManage ?? false;
$logo = $configuracao['logo'] ?? '';
$logoUrl = $logo !== '' ? APP_STORAGE_URL . '/' . ltrim($logo, '/') : '';
$readonly = $canManage ? '' : 'readonly';
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p>
        <h1 class="mt-2 text-2xl font-semibold">Centro administrativo</h1>
        <p class="mt-2 text-sm text-slate-300">Personalize dados, identidade visual e regras do salao.</p>
    </div>

    <div class="grid grid-cols-2 gap-2 rounded-3xl border border-slate-200 bg-white p-2 text-sm font-semibold shadow-sm sm:grid-cols-4">
        <a href="configuracoes.php?tab=geral" class="rounded-2xl bg-slate-900 px-3 py-2 text-center text-white">Geral</a>
        <a href="configuracoes.php?tab=horarios" class="rounded-2xl px-3 py-2 text-center text-slate-700">Horarios</a>
        <a href="configuracoes.php?tab=feriados" class="rounded-2xl px-3 py-2 text-center text-slate-700">Feriados</a>
        <a href="configuracoes.php?tab=notificacoes" class="rounded-2xl px-3 py-2 text-center text-slate-700">Notificacoes</a>
    </div>

    <?php if ($msg = getFlash('success')): ?>
        <div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($msg = getFlash('error')): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Identidade do salao</h2>
        <form method="post" class="mt-4 space-y-3">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="geral">
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-sm text-slate-600">Nome do salao
                    <input <?= $readonly ?> type="text" name="nome_salao" value="<?= htmlspecialchars($configuracao['nome_salao'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Telefone
                    <input <?= $readonly ?> type="text" name="telefone" value="<?= htmlspecialchars($configuracao['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">WhatsApp
                    <input <?= $readonly ?> type="text" name="whatsapp" value="<?= htmlspecialchars($configuracao['whatsapp'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">E-mail
                    <input <?= $readonly ?> type="email" name="email" value="<?= htmlspecialchars($configuracao['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Instagram
                    <input <?= $readonly ?> type="text" name="instagram" value="<?= htmlspecialchars($configuracao['instagram'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Facebook
                    <input <?= $readonly ?> type="text" name="facebook" value="<?= htmlspecialchars($configuracao['facebook'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600 sm:col-span-2">Endereco
                    <input <?= $readonly ?> type="text" name="endereco" value="<?= htmlspecialchars($configuracao['endereco'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Cidade
                    <input <?= $readonly ?> type="text" name="cidade" value="<?= htmlspecialchars($configuracao['cidade'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Estado
                    <input <?= $readonly ?> type="text" name="estado" value="<?= htmlspecialchars($configuracao['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">CEP
                    <input <?= $readonly ?> type="text" name="cep" value="<?= htmlspecialchars($configuracao['cep'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Cor primaria
                    <input <?= $readonly ?> type="color" name="cor_primaria" value="<?= htmlspecialchars($configuracao['cor_primaria'] ?? '#EC4899', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 h-11 w-full rounded-2xl border border-slate-200 px-2 py-1">
                </label>
                <label class="text-sm text-slate-600">Cor secundaria
                    <input <?= $readonly ?> type="color" name="cor_secundaria" value="<?= htmlspecialchars($configuracao['cor_secundaria'] ?? '#F5C2D3', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 h-11 w-full rounded-2xl border border-slate-200 px-2 py-1">
                </label>
            </div>
            <?php if ($canManage): ?>
                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar configuracoes</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Logotipo</h2>
        <?php if ($canManage): ?>
            <form method="post" enctype="multipart/form-data" class="mt-3 space-y-3">
                <?= csrfField() ?>
                <input type="hidden" name="acao" value="logo">
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Enviar logotipo</button>
            </form>
        <?php endif; ?>

        <?php if ($logoUrl !== ''): ?>
            <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-sm font-semibold text-slate-700">Logotipo atual</p>
                <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Logotipo" class="mt-3 max-h-32 rounded-2xl object-contain">
            </div>
        <?php endif; ?>
    </div>
</section>
