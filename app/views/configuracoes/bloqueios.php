<?php
$bloqueios = $bloqueios ?? [];
$profissionais = $profissionais ?? [];
$canManage = $canManage ?? false;
$tipos = [
    'feriado' => 'Feriado',
    'ferias' => 'Ferias',
    'treinamento' => 'Treinamento',
    'manutencao' => 'Manutencao',
    'personalizado' => 'Bloqueio personalizado',
];
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Configuracoes</p>
        <h1 class="mt-2 text-2xl font-semibold">Bloqueios da agenda</h1>
    </div>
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
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="bloqueio_salvar">
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-sm text-slate-600">Tipo
                    <select name="tipo" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                        <?php foreach ($tipos as $valor => $label): ?>
                            <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="text-sm text-slate-600">Profissional
                    <select name="profissional_id" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                        <option value="">Todos</option>
                        <?php foreach ($profissionais as $profissional): ?>
                            <option value="<?= (int)$profissional['id'] ?>"><?= htmlspecialchars($profissional['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="text-sm text-slate-600 sm:col-span-2">Descricao
                    <input type="text" name="descricao" required class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Data
                    <input type="date" name="data" required class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Ativo
                    <select name="ativo" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                        <option value="1">Sim</option>
                        <option value="0">Nao</option>
                    </select>
                </label>
                <label class="text-sm text-slate-600">Hora inicio
                    <input type="time" name="hora_inicio" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600">Hora fim
                    <input type="time" name="hora_fim" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
            </div>
            <button type="submit" class="mt-4 rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Adicionar bloqueio</button>
        </form>
    <?php endif; ?>

    <div class="space-y-3">
        <?php foreach ($bloqueios as $bloqueio): ?>
            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="font-semibold text-slate-800"><?= htmlspecialchars($bloqueio['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-sm text-slate-500">
                            <?= htmlspecialchars($tipos[$bloqueio['tipo'] ?? 'personalizado'] ?? 'Bloqueio', ENT_QUOTES, 'UTF-8') ?>
                            em <?= htmlspecialchars($bloqueio['data'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            <?= !empty($bloqueio['hora_inicio']) ? ' das ' . htmlspecialchars(substr((string)$bloqueio['hora_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') : '' ?>
                            <?= !empty($bloqueio['hora_fim']) ? ' ate ' . htmlspecialchars(substr((string)$bloqueio['hora_fim'], 0, 5), ENT_QUOTES, 'UTF-8') : '' ?>
                        </p>
                        <p class="text-sm text-slate-500"><?= !empty($bloqueio['profissional_nome']) ? htmlspecialchars($bloqueio['profissional_nome'], ENT_QUOTES, 'UTF-8') : 'Todos os profissionais' ?> · <?= !empty($bloqueio['ativo']) ? 'Ativo' : 'Inativo' ?></p>
                    </div>
                    <?php if ($canManage): ?>
                        <form method="post" onsubmit="return confirm('Remover este bloqueio?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="acao" value="bloqueio_remover">
                            <input type="hidden" name="id" value="<?= (int)$bloqueio['id'] ?>">
                            <button type="submit" class="rounded-2xl bg-rose-600 px-3 py-2 text-sm font-semibold text-white">Remover</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($bloqueios)): ?><div class="rounded-3xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-600">Nenhum bloqueio cadastrado.</div><?php endif; ?>
    </div>
</section>
