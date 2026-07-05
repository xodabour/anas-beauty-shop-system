<?php
$agendamento = $agendamento ?? [];
$canManage = $canManage ?? false;
$dataSelecionada = $dataSelecionada ?? ($agendamento['data'] ?? date('Y-m-d'));
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Agendamento</p>
        <h1 class="text-xl font-semibold">Detalhes</h1>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="space-y-3 text-sm text-slate-700">
            <div><span class="font-semibold">Cliente:</span> <?= htmlspecialchars($agendamento['cliente_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Profissional:</span> <?= htmlspecialchars($agendamento['profissional_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Procedimento:</span> <?= htmlspecialchars($agendamento['procedimento_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Data:</span> <?= htmlspecialchars($agendamento['data'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Horário:</span> <?= htmlspecialchars(($agendamento['hora_inicio'] ?? '') . ' - ' . ($agendamento['hora_fim'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Status:</span> <?= htmlspecialchars($agendamento['status_nome'] ?? 'Agendado', ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Valor:</span> R$ <?= htmlspecialchars((string)($agendamento['valor'] ?? '0,00'), ENT_QUOTES, 'UTF-8') ?></div>
            <div><span class="font-semibold">Observações:</span> <?= nl2br(htmlspecialchars($agendamento['observacoes'] ?? 'Nenhuma.', ENT_QUOTES, 'UTF-8')) ?></div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <?php if ($canManage): ?>
                <a href="agenda.php?action=edit&id=<?= (int)($agendamento['id'] ?? 0) ?>&data=<?= urlencode($dataSelecionada) ?>" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Editar</a>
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
</section>
