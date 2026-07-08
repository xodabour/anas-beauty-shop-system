<?php
$agendamento = $agendamento ?? [];
$itens = $agendamento['itens'] ?? [];
$canManage = $canManage ?? false;
$dataSelecionada = $dataSelecionada ?? ($agendamento['data'] ?? date('Y-m-d'));
$pagamentos = $pagamentos ?? [];
$totalRecebido = (float)($totalRecebido ?? 0);
$saldoPendente = (float)($saldoPendente ?? 0);
$formasPagamento = $formasPagamento ?? [];
$financeiroStatus = $financeiroStatus ?? null;
$valorTotal = (float)($agendamento['valor_total'] ?? $agendamento['valor'] ?? 0);
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Agendamento</p>
        <h1 class="text-xl font-semibold">Detalhes</h1>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="space-y-3 text-sm text-slate-700">
            <div><span class="font-semibold">Cliente:</span> <?= htmlspecialchars($agendamento['cliente_nome'] ?? 'Nao informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Data:</span> <?= htmlspecialchars($agendamento['data'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Status geral:</span> <?= htmlspecialchars($agendamento['status_nome'] ?? 'Agendado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Valor total:</span> R$ <?= number_format($valorTotal, 2, ',', '.') ?></div>
            <div><span class="font-semibold">Observacoes gerais:</span> <?= nl2br(htmlspecialchars($agendamento['observacoes'] ?? 'Nenhuma.', ENT_QUOTES, 'UTF-8')) ?></div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <?php if ($canManage): ?>
                <a href="agenda.php?action=edit&id=<?= (int)($agendamento['id'] ?? 0) ?>&data=<?= urlencode($dataSelecionada) ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
                <form method="post" onsubmit="return confirm('Confirmar conclusao deste atendimento?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="acao" value="complete">
                    <input type="hidden" name="complete" value="<?= (int)($agendamento['id'] ?? 0) ?>">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm text-white">Concluir</button>
                </form>
                <form method="post" onsubmit="return confirm('Deseja cancelar este agendamento?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="acao" value="cancel">
                    <input type="hidden" name="cancel" value="<?= (int)($agendamento['id'] ?? 0) ?>">
                    <button type="submit" class="rounded-lg bg-amber-500 px-3 py-2 text-sm text-white">Cancelar</button>
                </form>
            <?php endif; ?>
            <a href="agenda.php?data=<?= urlencode($dataSelecionada) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">Voltar</a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Servicos</h2>
        <?php if (empty($itens)): ?>
            <p class="mt-2 text-sm text-slate-500">Nenhum servico vinculado.</p>
        <?php else: ?>
            <div class="mt-3 space-y-3">
                <?php foreach ($itens as $item): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-800"><?= htmlspecialchars($item['procedimento_nome'] ?? 'Procedimento', ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="mt-1 text-slate-600"><?= htmlspecialchars($item['profissional_nome'] ?? 'Profissional', ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"><?= htmlspecialchars($item['status_nome'] ?? 'Status', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="mt-3 grid gap-2 sm:grid-cols-4">
                            <div><span class="font-semibold">Horario:</span> <?= htmlspecialchars(($item['hora_inicio'] ?? '') . ' - ' . ($item['hora_fim'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                            <div><span class="font-semibold">Duracao:</span> <?= (int)($item['duracao_minutos'] ?? 0) ?> min</div>
                            <div><span class="font-semibold">Valor:</span> R$ <?= number_format((float)($item['valor'] ?? 0), 2, ',', '.') ?></div>
                            <div><span class="font-semibold">Ordem:</span> <?= (int)($item['ordem'] ?? 1) ?></div>
                        </div>
                        <?php if (!empty($item['observacoes'])): ?>
                            <p class="mt-2 text-slate-500"><?= nl2br(htmlspecialchars($item['observacoes'], ENT_QUOTES, 'UTF-8')) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-800">Pagamento</h2>
            <?php if ($financeiroStatus): ?>
                <span class="rounded-full px-3 py-1 text-xs font-semibold <?= htmlspecialchars($financeiroStatus['class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($financeiroStatus['label'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-slate-500">Valor do atendimento</p>
                <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format($valorTotal, 2, ',', '.') ?></p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-slate-500">Total recebido</p>
                <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format($totalRecebido, 2, ',', '.') ?></p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-slate-500">Saldo pendente</p>
                <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format($saldoPendente, 2, ',', '.') ?></p>
            </div>
        </div>

        <div class="mt-4">
            <h3 class="text-sm font-semibold text-slate-700">Historico de pagamentos</h3>
            <?php if (empty($pagamentos)): ?>
                <p class="mt-2 text-sm text-slate-500">Nenhum pagamento registrado.</p>
            <?php else: ?>
                <div class="mt-2 space-y-2">
                    <?php foreach ($pagamentos as $pagamento): ?>
                        <div class="rounded-lg border border-slate-200 p-3 text-sm text-slate-700">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold">R$ <?= number_format((float)($pagamento['valor'] ?? 0), 2, ',', '.') ?></span>
                                <span><?= htmlspecialchars($pagamento['forma_pagamento_nome'] ?? 'Forma nao informada', ENT_QUOTES, 'UTF-8') ?></span>
                                <span><?= htmlspecialchars($pagamento['data_pagamento'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <?php if (!empty($pagamento['observacoes'])): ?>
                                <p class="mt-2 text-slate-500"><?= nl2br(htmlspecialchars($pagamento['observacoes'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($canManage): ?>
            <form method="post" class="mt-4 space-y-3 border-t border-slate-200 pt-4">
                <?= csrfField() ?>
                <input type="hidden" name="acao" value="registrar_pagamento">
                <input type="hidden" name="agendamento_id" value="<?= (int)($agendamento['id'] ?? 0) ?>">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Forma de pagamento</label>
                        <select name="forma_pagamento_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                            <option value="">Selecione</option>
                            <?php foreach ($formasPagamento as $formaPagamento): ?>
                                <option value="<?= (int)$formaPagamento['id'] ?>"><?= htmlspecialchars($formaPagamento['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Valor</label>
                        <input type="text" name="valor" required value="<?= $saldoPendente > 0 ? htmlspecialchars(number_format($saldoPendente, 2, ',', '.'), ENT_QUOTES, 'UTF-8') : '' ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Observacoes</label>
                    <textarea name="observacoes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"></textarea>
                </div>

                <button type="submit" <?= ($saldoPendente <= 0 || empty($formasPagamento)) ? 'disabled' : '' ?> class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:bg-slate-300">Registrar pagamento</button>
            </form>
        <?php endif; ?>
    </div>
</section>
