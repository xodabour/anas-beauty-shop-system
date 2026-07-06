<?php
$cliente = $cliente ?? [];
$historico = $historico ?? [];
$resumo = $resumo ?? [];
$anexos = $anexos ?? [];
$canUpload = $canUpload ?? false;
$canRemove = $canRemove ?? false;
$canManage = $canManage ?? false;
$statusClasses = [
    1 => 'bg-slate-100 text-slate-700',
    2 => 'bg-sky-100 text-sky-700',
    3 => 'bg-amber-100 text-amber-700',
    4 => 'bg-emerald-100 text-emerald-700',
    5 => 'bg-rose-100 text-rose-700',
    6 => 'bg-violet-100 text-violet-700',
];
?>
<section class="space-y-4 pb-20">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Cliente</p>
        <h1 class="text-xl font-semibold"><?= htmlspecialchars($cliente['nome'] ?? 'Cliente', ENT_QUOTES, 'UTF-8') ?></h1>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="space-y-3 text-sm text-slate-700">
            <div><span class="font-semibold">Telefone:</span> <?= htmlspecialchars($cliente['telefone'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">WhatsApp:</span> <?= htmlspecialchars($cliente['whatsapp'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Instagram:</span> <?= htmlspecialchars($cliente['instagram'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Aniversário:</span> <?= htmlspecialchars($cliente['aniversario'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Status:</span> <?= !empty($cliente['ativo']) ? 'Ativo' : 'Inativo' ?></div>
            <div><span class="font-semibold">Observações:</span> <?= nl2br(htmlspecialchars($cliente['observacoes'] ?? 'Nenhuma observação.', ENT_QUOTES, 'UTF-8')) ?></div>
        </div>

        <div class="mt-4 flex gap-2">
            <?php if ($canManage): ?>
                <a href="clientes.php?action=edit&id=<?= (int)($cliente['id'] ?? 0) ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
            <?php endif; ?>
            <a href="clientes.php" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">Voltar</a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Atendimentos</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($resumo['total_atendimentos'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Total gasto</p>
                <p class="mt-1 text-xl font-semibold text-slate-800">R$ <?= number_format((float)($resumo['total_gasto'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-sky-50 p-3">
                <p class="text-slate-500">Último atendimento</p>
                <p class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars(($resumo['ultimo_atendimento']['data'] ?? 'Nenhum') . ' ' . ($resumo['ultimo_atendimento']['hora_inicio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-3">
                <p class="text-slate-500">Próximo</p>
                <p class="mt-1 text-sm font-semibold text-emerald-700"><?= htmlspecialchars((($resumo['proximo_agendamento']['data'] ?? '') !== '' ? ($resumo['proximo_agendamento']['data'] . ' ' . ($resumo['proximo_agendamento']['hora_inicio'] ?? '')) : 'Nenhum'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800">Anexos</h2>
            <span class="text-sm text-slate-500"><?= count($anexos) ?> arquivos</span>
        </div>

        <?php if ($canUpload): ?>
            <form method="post" enctype="multipart/form-data" class="mb-3 space-y-2">
                <?= csrfField() ?>
                <input type="hidden" name="tipo" value="upload">
                <input type="hidden" name="cliente_id" value="<?= (int)($cliente['id'] ?? 0) ?>">
                <label class="block text-sm text-slate-600">
                    <span class="mb-1 block">Adicionar arquivo</span>
                    <input type="file" name="anexo" accept="image/png,image/jpeg,image/webp,application/pdf" class="w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Enviar</button>
            </form>
        <?php endif; ?>

        <?php if (empty($anexos)): ?>
            <div class="rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-600">Nenhum anexo para este cliente.</div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($anexos as $anexo): ?>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($anexo['nome_original'] ?? 'Arquivo', ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-slate-500"><?= htmlspecialchars($anexo['mime_type'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="<?= htmlspecialchars(APP_STORAGE_URL . '/' . ltrim($anexo['caminho'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-slate-700">Visualizar</a>
                        <?php if ($canRemove): ?>
                            <form method="post" onsubmit="return confirm('Deseja remover este arquivo?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="acao" value="remove_file">
                                <input type="hidden" name="remove_file" value="<?= (int)($anexo['id'] ?? 0) ?>">
                                <input type="hidden" name="cliente_id" value="<?= (int)($cliente['id'] ?? 0) ?>">
                                <button type="submit" class="text-sm font-semibold text-rose-600">Remover</button>
                            </form>
                        <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800">Histórico de atendimentos</h2>
            <span class="text-sm text-slate-500"><?= count($historico) ?> itens</span>
        </div>

        <?php if (empty($historico)): ?>
            <div class="rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-600">
                Nenhum atendimento registrado para este cliente.
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($historico as $item): ?>
                    <?php $statusClass = $statusClasses[(int)($item['status_id'] ?? 1)] ?? $statusClasses[1]; ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($item['data'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($item['hora_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="mt-1 text-sm text-slate-600"><?= htmlspecialchars($item['procedimento_nome'] ?? 'Procedimento', ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?= $statusClass ?>"><?= htmlspecialchars($item['status_nome'] ?? 'Agendado', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="mt-2 space-y-1 text-sm text-slate-600">
                            <div><span class="font-semibold text-slate-700">Profissional:</span> <?= htmlspecialchars($item['profissional_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
                            <div><span class="font-semibold text-slate-700">Valor:</span> R$ <?= number_format((float)($item['valor'] ?? 0), 2, ',', '.') ?></div>
                            <?php if (!empty($item['observacoes'])): ?>
                                <div><span class="font-semibold text-slate-700">Obs.:</span> <?= htmlspecialchars($item['observacoes'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
