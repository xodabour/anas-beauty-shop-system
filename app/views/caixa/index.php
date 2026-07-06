<?php
$caixa = $caixa ?? null;
$resumo = $resumo ?? null;
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
$caixaAberto = $caixa && ($caixa['status'] ?? '') === 'aberto';
$caixaFechado = $caixa && ($caixa['status'] ?? '') === 'fechado';
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Caixa Diario</p>
        <h1 class="mt-2 text-2xl font-semibold">Caixa do dia</h1>
        <p class="mt-2 text-sm text-slate-300">Abertura, movimentacoes e fechamento simples.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!$caixa): ?>
        <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="abrir">
            <h2 class="text-base font-semibold text-slate-800">Abrir caixa</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="text-sm text-slate-600">Saldo inicial
                    <input type="text" name="saldo_inicial" value="0,00" required class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                </label>
                <label class="text-sm text-slate-600 sm:col-span-2">Observacoes
                    <textarea name="observacoes" rows="3" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></textarea>
                </label>
            </div>
            <button type="submit" class="mt-4 rounded-2xl bg-pink-600 px-4 py-2 text-sm font-semibold text-white">Abrir caixa</button>
        </form>
    <?php else: ?>
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Resumo</h2>
                    <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($caixa['data_caixa'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="rounded-full px-3 py-1 text-sm font-semibold <?= $caixaAberto ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' ?>">
                    <?= htmlspecialchars(ucfirst((string)($caixa['status'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Saldo inicial</p>
                    <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format((float)($caixa['saldo_inicial'] ?? 0), 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Total recebido geral</p>
                    <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format((float)($resumo['total_recebido'] ?? 0), 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Reforcos</p>
                    <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format((float)($resumo['total_reforcos'] ?? 0), 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Sangrias</p>
                    <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format((float)($resumo['total_sangrias'] ?? 0), 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Total esperado do dia</p>
                    <p class="mt-1 font-semibold text-slate-800">R$ <?= number_format((float)($resumo['saldo_esperado'] ?? 0), 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Saldo final</p>
                    <p class="mt-1 font-semibold text-slate-800"><?= $resumo['saldo_final'] === null ? '-' : 'R$ ' . number_format((float)$resumo['saldo_final'], 2, ',', '.') ?></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-500">Diferenca</p>
                    <p class="mt-1 font-semibold text-slate-800"><?= $resumo['diferenca'] === null ? '-' : 'R$ ' . number_format((float)$resumo['diferenca'], 2, ',', '.') ?></p>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Recebimentos por forma</h2>
            <?php if (empty($resumo['recebidos_por_forma'])): ?>
                <p class="mt-2 text-sm text-slate-500">Nenhum recebimento registrado hoje.</p>
            <?php else: ?>
                <div class="mt-3 space-y-2">
                    <?php foreach ($resumo['recebidos_por_forma'] as $item): ?>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 p-3 text-sm">
                            <span class="text-slate-600"><?= htmlspecialchars($item['forma_pagamento_nome'] ?? 'Forma nao informada', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="font-semibold text-slate-800">R$ <?= number_format((float)($item['total'] ?? 0), 2, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($caixaAberto): ?>
            <div class="grid gap-4 md:grid-cols-2">
                <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                    <?= csrfField() ?>
                    <input type="hidden" name="acao" value="reforco">
                    <input type="hidden" name="caixa_id" value="<?= (int)($caixa['id'] ?? 0) ?>">
                    <h2 class="text-base font-semibold text-slate-800">Registrar reforco</h2>
                    <label class="mt-3 block text-sm text-slate-600">Valor
                        <input type="text" name="valor" required class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                    </label>
                    <label class="mt-3 block text-sm text-slate-600">Observacoes
                        <textarea name="observacoes" rows="3" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></textarea>
                    </label>
                    <button type="submit" class="mt-4 rounded-2xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Registrar reforco</button>
                </form>

                <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                    <?= csrfField() ?>
                    <input type="hidden" name="acao" value="sangria">
                    <input type="hidden" name="caixa_id" value="<?= (int)($caixa['id'] ?? 0) ?>">
                    <h2 class="text-base font-semibold text-slate-800">Registrar sangria</h2>
                    <label class="mt-3 block text-sm text-slate-600">Valor
                        <input type="text" name="valor" required class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                    </label>
                    <label class="mt-3 block text-sm text-slate-600">Observacoes
                        <textarea name="observacoes" rows="3" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></textarea>
                    </label>
                    <button type="submit" class="mt-4 rounded-2xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white">Registrar sangria</button>
                </form>
            </div>

            <form method="post" class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm" onsubmit="return confirm('Confirmar fechamento do caixa? Após fechar, não será possível registrar novas movimentações hoje.');">
                <?= csrfField() ?>
                <input type="hidden" name="acao" value="fechar">
                <input type="hidden" name="caixa_id" value="<?= (int)($caixa['id'] ?? 0) ?>">
                <h2 class="text-base font-semibold text-slate-800">Fechar caixa</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="text-sm text-slate-600">Saldo final
                        <input type="text" name="saldo_final" required value="<?= htmlspecialchars(number_format((float)($resumo['saldo_esperado'] ?? 0), 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2">
                    </label>
                    <label class="text-sm text-slate-600 sm:col-span-2">Observacoes
                        <textarea name="observacoes" rows="3" class="mt-1 w-full rounded-2xl border border-slate-200 px-3 py-2"></textarea>
                    </label>
                </div>
                <button type="submit" class="mt-4 rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Fechar caixa</button>
            </form>
        <?php elseif ($caixaFechado): ?>
            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                Caixa fechado. Esta tela esta disponivel somente para consulta.
            </div>
        <?php endif; ?>

        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Historico de movimentacoes</h2>
            <?php if (empty($resumo['movimentacoes'])): ?>
                <p class="mt-2 text-sm text-slate-500">Nenhuma movimentacao registrada.</p>
            <?php else: ?>
                <div class="mt-3 space-y-2">
                    <?php foreach ($resumo['movimentacoes'] as $movimentacao): ?>
                        <div class="rounded-2xl border border-slate-200 p-3 text-sm text-slate-700">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold"><?= htmlspecialchars(ucfirst((string)($movimentacao['tipo'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                <span>R$ <?= number_format((float)($movimentacao['valor'] ?? 0), 2, ',', '.') ?></span>
                                <span><?= htmlspecialchars($movimentacao['criado_em'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <?php if (!empty($movimentacao['observacoes'])): ?>
                                <p class="mt-2 text-slate-500"><?= nl2br(htmlspecialchars($movimentacao['observacoes'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
