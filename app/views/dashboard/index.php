<?php
$userName = $_SESSION['user_nome'] ?? 'Usuário';
$roleNome = $_SESSION['user_role_nome'] ?? 'Administrador';
$kpisHoje = $kpisHoje ?? [];
$kpisSemana = $kpisSemana ?? [];
$kpisMes = $kpisMes ?? [];
$proximosAtendimentos = $proximosAtendimentos ?? [];
$alertas = $alertas ?? [];
$resumoSistema = $resumoSistema ?? [];
$permissions = $_SESSION['user_permissions'] ?? [];
$caixaStatusHoje = $caixaStatusHoje ?? null;
?>
<section class="space-y-4 pb-24">
    <div class="rounded-3xl bg-gradient-to-r from-pink-500 to-rose-400 p-5 text-white shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide">Painel principal</p>
        <h1 class="mt-2 text-2xl font-semibold">Olá, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>.</h1>
        <p class="mt-2 text-sm text-pink-50">Cargo: <?= htmlspecialchars($roleNome, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="mt-1 text-sm text-pink-50">Acompanhe o salão com indicadores reais e atualizados.</p>
    </div>

    <?php if ($caixaStatusHoje !== null): ?>
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Caixa diário</h2>
                    <?php if ($caixaStatusHoje === 'nao_aberto'): ?>
                        <p class="mt-1 text-sm text-amber-700">Caixa do dia ainda não foi aberto.</p>
                    <?php elseif ($caixaStatusHoje === 'fechado'): ?>
                        <p class="mt-1 text-sm text-slate-600">Caixa do dia já foi fechado.</p>
                    <?php endif; ?>
                </div>
                <a href="caixa.php" class="rounded-2xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">
                    <?= $caixaStatusHoje === 'nao_aberto' ? 'Abrir Caixa' : ($caixaStatusHoje === 'fechado' ? 'Ver Caixa' : 'Ir para Caixa') ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-800">Configuracao do sistema</h2>
            <?php if (in_array('configuracoes', $permissions, true)): ?>
                <a href="configuracoes.php" class="rounded-2xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">Abrir</a>
            <?php endif; ?>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Expediente</p>
                <p class="mt-1 font-semibold text-slate-800"><?= htmlspecialchars($resumoSistema['expediente_configurado'] ?? '0/7 dias', ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Bloqueios futuros</p>
                <p class="mt-1 font-semibold text-slate-800"><?= (int)($resumoSistema['bloqueios_futuros'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Logo</p>
                <p class="mt-1 font-semibold text-slate-800"><?= !empty($resumoSistema['logo_cadastrada']) ? 'Cadastrada' : 'Pendente' ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Notificacoes</p>
                <p class="mt-1 font-semibold text-slate-800"><?= !empty($resumoSistema['notificacoes_ativas']) ? 'Ativas' : 'Inativas' ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Hoje</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Agendados</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisHoje['agendados'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Concluídos</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisHoje['concluidos'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Cancelados</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisHoje['cancelados'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Ocupação</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (float)($kpisHoje['taxa_ocupacao'] ?? 0) ?>%</p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-3">
                <p class="text-slate-500">Previsto</p>
                <p class="mt-1 text-lg font-semibold text-emerald-700">R$ <?= number_format((float)($kpisHoje['faturamento_previsto'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-3">
                <p class="text-slate-500">Realizado</p>
                <p class="mt-1 text-lg font-semibold text-emerald-700">R$ <?= number_format((float)($kpisHoje['faturamento_realizado'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Recebido</p>
                <p class="mt-1 text-lg font-semibold text-slate-800">R$ <?= number_format((float)($kpisHoje['valor_recebido'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Pendente</p>
                <p class="mt-1 text-lg font-semibold text-slate-800">R$ <?= number_format((float)($kpisHoje['valor_pendente'] ?? 0), 2, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Próximos atendimentos</h2>
        <div class="mt-3 space-y-2">
            <?php if (empty($proximosAtendimentos)): ?>
                <div class="rounded-2xl border border-dashed border-slate-300 p-3 text-sm text-slate-600">Nenhum atendimento para hoje.</div>
            <?php else: ?>
                <?php foreach ($proximosAtendimentos as $item): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($item['hora_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($item['hora_fim'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-sm text-slate-600"><?= htmlspecialchars($item['cliente_nome'] ?? 'Cliente', ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="rounded-full bg-pink-100 px-2.5 py-1 text-[11px] font-semibold text-pink-700"><?= htmlspecialchars($item['procedimento_nome'] ?? 'Atendimento', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Resumo da semana</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Atendimentos</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisSemana['total_atendimentos'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Faturamento</p>
                <p class="mt-1 text-lg font-semibold text-slate-800">R$ <?= number_format((float)($kpisSemana['faturamento'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Novos clientes</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisSemana['novos_clientes'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Top procedimento</p>
                <p class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars(($kpisSemana['procedimento_mais_realizado']['nome'] ?? 'Nenhum'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Resumo do mês</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Clientes atendidos</p>
                <p class="mt-1 text-xl font-semibold text-slate-800"><?= (int)($kpisMes['total_clientes_atendidos'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Total faturado</p>
                <p class="mt-1 text-lg font-semibold text-slate-800">R$ <?= number_format((float)($kpisMes['total_faturado'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Ticket médio</p>
                <p class="mt-1 text-lg font-semibold text-slate-800">R$ <?= number_format((float)($kpisMes['ticket_medio'] ?? 0), 2, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3">
                <p class="text-slate-500">Cancelamento</p>
                <p class="mt-1 text-lg font-semibold text-slate-800"><?= (float)($kpisMes['taxa_cancelamento'] ?? 0) ?>%</p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Alertas</h2>
        <div class="mt-3 space-y-2">
            <?php if (empty($alertas['aniversariantes']) && empty($alertas['sem_retorno']) && empty($alertas['procedimentos_inativos']) && empty($alertas['profissionais_inativos'])): ?>
                <div class="rounded-2xl border border-dashed border-slate-300 p-3 text-sm text-slate-600">Nenhum alerta no momento.</div>
            <?php else: ?>
                <?php foreach ($alertas['aniversariantes'] as $item): ?>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">🎂 <?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?> faz aniversário hoje.</div>
                <?php endforeach; ?>
                <?php foreach ($alertas['sem_retorno'] as $item): ?>
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">⚠️ <?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?> sem retorno há muito tempo.</div>
                <?php endforeach; ?>
                <?php foreach ($alertas['procedimentos_inativos'] as $item): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">🛠️ Procedimento inativo: <?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
                <?php foreach ($alertas['profissionais_inativos'] as $item): ?>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">👤 Profissional inativo: <?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <?php if (in_array('agenda', $permissions, true) || in_array('minha_agenda', $permissions, true)): ?>
        <a href="agenda.php" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm font-semibold text-slate-700">Agenda de hoje</p>
            <p class="mt-2 text-sm text-slate-600">Acompanhe os atendimentos do dia.</p>
        </a>
        <?php endif; ?>
        <?php if (in_array('clientes', $permissions, true) || in_array('meus_clientes', $permissions, true)): ?>
        <a href="clientes.php" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm font-semibold text-slate-700">Clientes</p>
            <p class="mt-2 text-sm text-slate-600">Acompanhe cadastro e histórico.</p>
        </a>
        <?php endif; ?>
        <?php if (in_array('profissionais', $permissions, true)): ?>
        <a href="profissionais.php" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm font-semibold text-slate-700">Profissionais</p>
            <p class="mt-2 text-sm text-slate-600">Gerencie colaboradores e status.</p>
        </a>
        <?php endif; ?>
        <?php if (in_array('procedimentos', $permissions, true)): ?>
        <a href="procedimentos.php" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm font-semibold text-slate-700">Procedimentos</p>
            <p class="mt-2 text-sm text-slate-600">Organize serviços e tarifas.</p>
        </a>
        <?php endif; ?>
    </div>
</section>
