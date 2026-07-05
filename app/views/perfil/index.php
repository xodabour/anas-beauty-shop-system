<?php
$usuario = $usuario ?? [];
$nome = $usuario['nome'] ?? '';
$email = $usuario['email'] ?? '';
$roleNome = $usuario['role_nome'] ?? 'Administrador';
$permissions = $usuario['permissions'] ?? [];
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-gradient-to-r from-slate-800 to-slate-600 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide">Meu perfil</p>
        <h1 class="mt-2 text-2xl font-semibold"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="mt-2 text-sm text-slate-200">Gerencie seus dados e mantenha o acesso seguro.</p>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Informações pessoais</h2>
        <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Nome</p>
                <p class="mt-1 font-semibold text-slate-800"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">E-mail</p>
                <p class="mt-1 font-semibold text-slate-800"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Cargo</p>
                <p class="mt-1 font-semibold text-slate-800"><?= htmlspecialchars($roleNome, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Permissões</p>
                <p class="mt-1 font-semibold text-slate-800"><?= htmlspecialchars(implode(', ', $permissions), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>

    <form method="post" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="tipo" value="dados">
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Atualizar dados</h2>
            <div class="mt-3 space-y-3">
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">Nome</span>
                    <input type="text" name="nome" value="<?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">E-mail</span>
                    <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Salvar dados</button>
            </div>
        </div>
    </form>

    <form method="post" class="space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="tipo" value="senha">
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Alterar senha</h2>
            <div class="mt-3 space-y-3">
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">Senha atual</span>
                    <input type="password" name="senha_atual" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">Nova senha</span>
                    <input type="password" name="senha_nova" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">Confirmar senha</span>
                    <input type="password" name="senha_confirmacao" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <button type="submit" class="rounded-2xl bg-pink-500 px-4 py-2 text-sm font-semibold text-white">Atualizar senha</button>
            </div>
        </div>
    </form>
</section>
