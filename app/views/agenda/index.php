<?php
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
$dataSelecionada = $dataSelecionada ?? date('Y-m-d');
$agendamentos = $agendamentos ?? [];
$canManage = $canManage ?? false;
$horarioDia = $horarioDia ?? [];
$feriado = $feriado ?? null;
$bloqueioDia = $bloqueioDia ?? null;
$statusOptions = $statusOptions ?? [];
$statusIds = $statusIds ?? [];
$financeiroStatus = $financeiroStatus ?? [];
$dia = new DateTimeImmutable($dataSelecionada);
$diaLabel = $dia->format('d/m/Y');
$diaTexto = $dia->format('l');

$statusClasses = [
    'agendado' => 'bg-slate-100 text-slate-700',
    'confirmado' => 'bg-sky-100 text-sky-700',
    'em_atendimento' => 'bg-amber-100 text-amber-700',
    'concluido' => 'bg-emerald-100 text-emerald-700',
    'cancelado' => 'bg-rose-100 text-rose-700',
    'faltou' => 'bg-violet-100 text-violet-700',
];
$statusLabels = [];
foreach ($statusOptions as $statusId => $statusLabel) {
    $statusLabels[(int)$statusId] = [
        'label' => $statusLabel,
        'class' => 'bg-slate-100 text-slate-700',
    ];
}
foreach ($statusClasses as $statusKey => $statusClass) {
    $statusId = $statusIds[$statusKey] ?? null;
    if ($statusId !== null && isset($statusLabels[(int)$statusId])) {
        $statusLabels[(int)$statusId]['class'] = $statusClass;
    }
}

$slots = [];
if (!empty($horarioDia['aberto']) && !empty($horarioDia['hora_inicio']) && !empty($horarioDia['hora_fim'])) {
    $start = new DateTimeImmutable('2020-01-01 ' . substr((string)$horarioDia['hora_inicio'], 0, 5));
    $end = new DateTimeImmutable('2020-01-01 ' . substr((string)$horarioDia['hora_fim'], 0, 5));
    $intervalMinutes = max(5, (int)($horarioDia['intervalo_agendamentos'] ?? 30));
    $period = new DatePeriod($start, new DateInterval('PT' . $intervalMinutes . 'M'), $end);
    foreach ($period as $slot) {
        $slots[] = $slot->format('H:i');
    }
}

$ocupados = [];
foreach ($agendamentos as $agendamento) {
    $inicio = strtotime($agendamento['hora_inicio'] ?? '00:00');
    $fim = strtotime($agendamento['hora_fim'] ?? '00:00');
    if ($inicio === false || $fim === false) {
        continue;
    }

    foreach ($slots as $slot) {
        $slotTime = strtotime($slot);
        if ($slotTime >= $inicio && $slotTime < $fim) {
            $ocupados[$slot] = $agendamento;
        }
    }
}

$horariosLivres = count($slots) - count($ocupados);
$valorPrevisto = 0;
$valorConcluido = 0;
$statusCanceladoId = $statusIds['cancelado'] ?? null;
$statusConcluidoId = $statusIds['concluido'] ?? null;
foreach ($agendamentos as $agendamento) {
    $valor = (float)($agendamento['valor'] ?? 0);
    if ($statusCanceladoId === null || (int)($agendamento['status_id'] ?? 0) !== (int)$statusCanceladoId) {
        $valorPrevisto += $valor;
    }
    if ($statusConcluidoId !== null && (int)($agendamento['status_id'] ?? 0) === (int)$statusConcluidoId) {
        $valorConcluido += $valor;
    }
}

$prevDate = $dia->modify('-1 day')->format('Y-m-d');
$nextDate = $dia->modify('+1 day')->format('Y-m-d');
$todayDate = (new DateTimeImmutable('today'))->format('Y-m-d');
?>
<section class="space-y-4 pb-24">
    <div class="sticky top-0 z-20 rounded-3xl bg-slate-900 p-4 text-white shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Agenda</p>
                <h1 class="text-xl font-semibold">Agenda diária</h1>
            </div>
            <?php if ($canManage): ?>
                <a href="agenda.php?action=new&data=<?= urlencode($dataSelecionada) ?>" class="rounded-2xl bg-pink-500 px-4 py-3 text-sm font-semibold text-white shadow-lg">+ Novo</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Resumo do dia</p>
                <p class="text-lg font-semibold text-slate-800"><?= htmlspecialchars($diaLabel, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-full bg-pink-50 px-3 py-1 text-sm font-medium text-pink-700">
                <?= count($agendamentos) ?> atendimentos
            </div>
        </div>
        <?php if ($bloqueioDia): ?>
            <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                Bloqueio: <?= htmlspecialchars($bloqueioDia['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php elseif ($feriado): ?>
            <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                Feriado: <?= htmlspecialchars($feriado['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php elseif (empty($horarioDia['aberto'])): ?>
            <div class="mt-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                Salao fechado neste dia.
            </div>
        <?php endif; ?>

        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Horários livres</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= $horariosLivres ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Previsto</p>
                <p class="mt-1 text-xl font-semibold text-slate-800">R$ <?= number_format($valorPrevisto, 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-3">
                <p class="text-slate-500">Concluído</p>
                <p class="mt-1 text-xl font-semibold text-emerald-700">R$ <?= number_format($valorConcluido, 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-sky-50 p-3">
                <p class="text-slate-500">Dia</p>
                <p class="mt-1 text-xl font-semibold text-sky-700"><?= htmlspecialchars(ucfirst($diaTexto), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-3 shadow-sm">
        <div class="mb-3 flex items-center justify-between gap-2">
            <a href="agenda.php?data=<?= urlencode($prevDate) ?>" class="flex-1 rounded-2xl border border-slate-300 px-3 py-2 text-center text-sm font-semibold text-slate-700">Ontem</a>
            <a href="agenda.php?data=<?= urlencode($todayDate) ?>" class="flex-1 rounded-2xl bg-slate-800 px-3 py-2 text-center text-sm font-semibold text-white">Hoje</a>
            <a href="agenda.php?data=<?= urlencode($nextDate) ?>" class="flex-1 rounded-2xl border border-slate-300 px-3 py-2 text-center text-sm font-semibold text-slate-700">Amanhã</a>
        </div>

        <form method="get" class="flex gap-2">
            <input type="date" name="data" value="<?= htmlspecialchars($dataSelecionada, ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-2xl border border-slate-300 px-3 py-3 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            <button type="submit" class="rounded-2xl bg-pink-500 px-4 py-3 text-sm font-semibold text-white">Ver</button>
        </form>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-3 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800">Linha do tempo</h2>
            <span class="text-sm text-slate-500">Horários do dia</span>
        </div>

        <div class="space-y-2">
            <?php foreach ($slots as $slot): ?>
                <?php $ocupado = $ocupados[$slot] ?? null; ?>
                <?php $financeiroOcupado = $ocupado ? ($financeiroStatus[(int)($ocupado['id'] ?? 0)] ?? null) : null; ?>
                <div class="rounded-2xl border border-slate-200 p-3 <?= $ocupado ? 'bg-rose-50' : 'bg-slate-50' ?>">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-slate-700"><?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?= $ocupado ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= $ocupado ? 'Ocupado' : 'Livre' ?>
                            </span>
                        </div>
                        <?php if ($ocupado): ?>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold text-slate-700" style="background-color: <?= htmlspecialchars($ocupado['cor_agenda'] ?? '#f472b6', ENT_QUOTES, 'UTF-8') ?>20; color: <?= htmlspecialchars($ocupado['cor_agenda'] ?? '#db2777', ENT_QUOTES, 'UTF-8') ?>;">
                                <?= htmlspecialchars($ocupado['procedimento_nome'] ?? 'Atendimento', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($ocupado): ?>
                        <div class="mt-2 rounded-2xl border border-white/70 bg-white/80 p-3">
                            <a href="clientes.php?action=show&id=<?= (int)($ocupado['cliente_id'] ?? 0) ?>" class="text-sm font-semibold text-slate-800 hover:text-pink-600">
                                <?= htmlspecialchars($ocupado['cliente_nome'] ?? 'Cliente', ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <p class="mt-1 text-sm text-slate-600"><?= htmlspecialchars($ocupado['profissional_nome'] ?? '-', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($ocupado['hora_inicio'] ?? '') ?> - <?= htmlspecialchars($ocupado['hora_fim'] ?? '') ?></p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <?php if ($financeiroOcupado): ?>
                                    <span class="rounded-xl px-3 py-2 text-xs font-semibold <?= htmlspecialchars($financeiroOcupado['class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($financeiroOcupado['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <a href="agenda.php?action=show&id=<?= (int)$ocupado['id'] ?>&data=<?= urlencode($dataSelecionada) ?>" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Detalhes</a>
                                <?php if ($canManage): ?>
                                    <a href="agenda.php?action=edit&id=<?= (int)$ocupado['id'] ?>&data=<?= urlencode($dataSelecionada) ?>" class="rounded-xl bg-slate-800 px-3 py-2 text-xs font-semibold text-white">Editar</a>
                                    <form method="post" class="inline" onsubmit="return confirm('Confirmar conclusão deste atendimento?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="acao" value="complete">
                                        <input type="hidden" name="complete" value="<?= (int)$ocupado['id'] ?>">
                                        <button type="submit" class="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Concluir</button>
                                    </form>
                                    <form method="post" class="inline" onsubmit="return confirm('Deseja cancelar este agendamento?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="acao" value="cancel">
                                        <input type="hidden" name="cancel" value="<?= (int)$ocupado['id'] ?>">
                                        <button type="submit" class="rounded-xl bg-amber-500 px-3 py-2 text-xs font-semibold text-white">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="space-y-3">
        <?php foreach ($agendamentos as $agendamento): ?>
            <?php
            $statusIdAtual = (int)($agendamento['status_id'] ?? 0);
            $financeiroAgendamento = $financeiroStatus[(int)($agendamento['id'] ?? 0)] ?? null;
            $status = $statusLabels[$statusIdAtual] ?? [
                'label' => $agendamento['status_nome'] ?? 'Status',
                'class' => 'bg-slate-100 text-slate-700',
            ];
            ?>
            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm" style="border-left: 5px solid <?= htmlspecialchars($agendamento['cor_agenda'] ?? '#ec4899', ENT_QUOTES, 'UTF-8') ?>;">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($agendamento['hora_inicio'] ?? '') ?> - <?= htmlspecialchars($agendamento['hora_fim'] ?? '') ?></p>
                        <a href="clientes.php?action=show&id=<?= (int)($agendamento['cliente_id'] ?? 0) ?>" class="mt-1 text-base font-semibold text-slate-900 hover:text-pink-600">
                            <?= htmlspecialchars($agendamento['cliente_nome'] ?? 'Cliente', ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?= $status['class'] ?>"><?= htmlspecialchars($status['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($financeiroAgendamento): ?>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?= htmlspecialchars($financeiroAgendamento['class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($financeiroAgendamento['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-3 space-y-2 text-sm text-slate-600">
                    <div><span class="font-semibold text-slate-700">Procedimento:</span> <?= htmlspecialchars($agendamento['procedimento_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
                    <div><span class="font-semibold text-slate-700">Profissional:</span> <?= htmlspecialchars($agendamento['profissional_nome'] ?? 'Não informado', ENT_QUOTES, 'UTF-8') ?></div>
                    <div><span class="font-semibold text-slate-700">Duração:</span> <?= (int)($agendamento['duracao_minutos'] ?? 0) ?> min</div>
                    <div><span class="font-semibold text-slate-700">Valor:</span> R$ <?= number_format((float)($agendamento['valor'] ?? 0), 2, ',', '.') ?></div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="agenda.php?action=show&id=<?= (int)$agendamento['id'] ?>&data=<?= urlencode($dataSelecionada) ?>" class="flex-1 rounded-2xl border border-slate-300 px-3 py-3 text-center text-sm font-semibold text-slate-700">Ver detalhes</a>
                    <?php if ($canManage): ?>
                        <a href="agenda.php?action=edit&id=<?= (int)$agendamento['id'] ?>&data=<?= urlencode($dataSelecionada) ?>" class="flex-1 rounded-2xl bg-slate-800 px-3 py-3 text-center text-sm font-semibold text-white">Editar</a>
                        <form method="post" class="flex-1" onsubmit="return confirm('Confirmar conclusão deste atendimento?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="acao" value="complete">
                            <input type="hidden" name="complete" value="<?= (int)$agendamento['id'] ?>">
                            <button type="submit" class="w-full rounded-2xl bg-emerald-600 px-3 py-3 text-sm font-semibold text-white">Concluir</button>
                        </form>
                        <form method="post" class="flex-1" onsubmit="return confirm('Deseja cancelar este agendamento?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="acao" value="cancel">
                            <input type="hidden" name="cancel" value="<?= (int)$agendamento['id'] ?>">
                            <button type="submit" class="w-full rounded-2xl bg-amber-500 px-3 py-3 text-sm font-semibold text-white">Cancelar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($canManage): ?>
    <a href="agenda.php?action=new&data=<?= urlencode($dataSelecionada) ?>" class="fixed bottom-24 right-4 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-pink-600 text-3xl font-semibold text-white shadow-2xl">+</a>
<?php endif; ?>

