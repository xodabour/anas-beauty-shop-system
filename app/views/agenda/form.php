<?php
$flashError = getFlash('error');
$agendamento = $agendamento ?? null;
$clientes = $clientes ?? [];
$profissionais = $profissionais ?? [];
$procedimentos = $procedimentos ?? [];
$procedimentosPorProfissional = $procedimentosPorProfissional ?? [];
$mode = $mode ?? 'create';
$dataSelecionada = $dataSelecionada ?? date('Y-m-d');
$statusOptions = $statusOptions ?? [];
$statusPadraoId = (int)($statusPadraoId ?? 0);
$statusSelecionado = (int)($agendamento['status_id'] ?? $statusPadraoId);
$itens = $agendamento['itens'] ?? [];
if (empty($itens)) {
    $itens = [[
        'profissional_id' => $agendamento['profissional_id'] ?? '',
        'procedimento_id' => $agendamento['procedimento_id'] ?? '',
        'hora_inicio' => $agendamento['hora_inicio'] ?? '',
        'duracao_minutos' => $agendamento['duracao_minutos'] ?? $agendamento['duracao'] ?? '',
        'valor' => $agendamento['valor'] ?? '',
        'observacoes' => '',
    ]];
}
?>
<section class="space-y-4">
    <div class="rounded-3xl bg-slate-900 p-4 text-white">
        <p class="text-sm font-medium uppercase tracking-wide text-pink-300">Agenda</p>
        <h1 class="text-xl font-semibold"><?= $mode === 'edit' ? 'Editar agendamento' : 'Novo agendamento' ?></h1>
    </div>

    <?php if ($flashError): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)($agendamento['id'] ?? 0) ?>">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Cliente</label>
                <select name="cliente_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                    <option value="">Selecione</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= (int)$cliente['id'] ?>" <?= ((int)($agendamento['cliente_id'] ?? 0) === (int)$cliente['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cliente['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Data</label>
                <input type="date" name="data" value="<?= htmlspecialchars($agendamento['data'] ?? $dataSelecionada, ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Status geral</label>
            <select name="status_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                <?php if (empty($statusOptions)): ?>
                    <option value="">Status nao configurado</option>
                <?php else: ?>
                    <?php foreach ($statusOptions as $statusId => $statusLabel): ?>
                        <option value="<?= (int)$statusId ?>" <?= ($statusSelecionado === (int)$statusId) ? 'selected' : '' ?>><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Observacoes gerais</label>
            <textarea name="observacoes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"><?= htmlspecialchars($agendamento['observacoes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-800">Servicos</h2>
                <div class="text-sm font-semibold text-slate-700">Total: R$ <span id="total_servicos">0,00</span></div>
            </div>

            <div id="servicos_container" class="mt-3 space-y-3">
                <?php foreach ($itens as $itemIndex => $item): ?>
                    <div class="servico-item rounded-2xl border border-slate-200 bg-white p-3">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-700">Servico <span class="servico-numero"><?= $itemIndex + 1 ?></span></p>
                            <button type="button" class="remover-servico rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Remover item</button>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">Profissional</label>
                                <select name="profissional_id[]" required class="profissional-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                                    <option value="">Selecione</option>
                                    <?php foreach ($profissionais as $profissional): ?>
                                        <option value="<?= (int)$profissional['id'] ?>" <?= ((int)($item['profissional_id'] ?? 0) === (int)$profissional['id']) ? 'selected' : '' ?>><?= htmlspecialchars($profissional['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">Procedimento</label>
                                <select name="procedimento_id[]" required class="procedimento-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                                    <option value="">Selecione</option>
                                    <?php foreach ($procedimentos as $procedimento): ?>
                                        <option value="<?= (int)$procedimento['id'] ?>" data-duracao="<?= (int)$procedimento['duracao_minutos'] ?>" data-valor="<?= htmlspecialchars((string)$procedimento['valor'], ENT_QUOTES, 'UTF-8') ?>" <?= ((int)($item['procedimento_id'] ?? 0) === (int)$procedimento['id']) ? 'selected' : '' ?>><?= htmlspecialchars($procedimento['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">Hora inicial</label>
                                <input type="time" name="hora_inicio[]" value="<?= htmlspecialchars($item['hora_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">Duracao (min)</label>
                                <input type="number" name="duracao_minutos[]" min="1" value="<?= (int)($item['duracao_minutos'] ?? 0) ?>" required class="duracao-input w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">Valor</label>
                                <input type="text" name="valor[]" value="<?= htmlspecialchars($item['valor'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="valor-input w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="mb-1 block text-sm font-medium text-slate-700">Observacoes do item</label>
                            <textarea name="observacoes_item[]" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"><?= htmlspecialchars($item['observacoes'] ?? $item['item_observacoes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" id="adicionar_servico" class="mt-3 rounded-lg border border-pink-300 bg-white px-3 py-2 text-sm font-semibold text-pink-700">+ Adicionar servico</button>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
            <a href="agenda.php?data=<?= urlencode($dataSelecionada) ?>" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Voltar</a>
        </div>
    </form>
</section>

<script>
const procedimentosPorProfissional = <?= json_encode($procedimentosPorProfissional, JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
const container = document.getElementById('servicos_container');
const addButton = document.getElementById('adicionar_servico');
const totalLabel = document.getElementById('total_servicos');

function valorNumerico(valor) {
    if (!valor) {
        return 0;
    }

    valor = String(valor).trim();
    if (valor.includes(',')) {
        valor = valor.replace(/\./g, '').replace(',', '.');
    }

    const numero = Number(valor);
    return Number.isFinite(numero) ? numero : 0;
}

function formatarMoeda(valor) {
    return valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function procedimentoPermitido(profissionalId, procedimentoId) {
    if (!profissionalId || !procedimentoId) {
        return true;
    }

    const permitidos = procedimentosPorProfissional[profissionalId] || [];
    return permitidos.map(String).includes(String(procedimentoId));
}

function filtrarProcedimentos(item) {
    const profissional = item.querySelector('.profissional-select');
    const procedimento = item.querySelector('.procedimento-select');
    if (!profissional || !procedimento) {
        return;
    }

    const profissionalId = profissional.value;
    const procedimentoAtual = procedimento.value;
    Array.from(procedimento.options).forEach(function (option) {
        if (!option.value) {
            option.hidden = false;
            option.disabled = false;
            return;
        }

        const permitido = procedimentoPermitido(profissionalId, option.value);
        option.hidden = !permitido;
        option.disabled = !permitido;
    });

    if (procedimentoAtual && !procedimentoPermitido(profissionalId, procedimentoAtual)) {
        procedimento.value = '';
        preencherProcedimento(item, null);
    }
}

function preencherProcedimento(item, option) {
    const duracao = item.querySelector('.duracao-input');
    const valor = item.querySelector('.valor-input');
    if (option && option.value) {
        if (duracao) {
            duracao.value = option.getAttribute('data-duracao') || '';
        }
        if (valor) {
            valor.value = option.getAttribute('data-valor') || '';
        }
    }
    atualizarTotal();
}

function atualizarTotal() {
    let total = 0;
    container.querySelectorAll('.valor-input').forEach(function (input) {
        total += valorNumerico(input.value);
    });
    totalLabel.textContent = formatarMoeda(total);
}

function atualizarNumeros() {
    const itens = container.querySelectorAll('.servico-item');
    itens.forEach(function (item, index) {
        const numero = item.querySelector('.servico-numero');
        if (numero) {
            numero.textContent = String(index + 1);
        }
        const remover = item.querySelector('.remover-servico');
        if (remover) {
            remover.disabled = itens.length <= 1;
            remover.classList.toggle('opacity-50', itens.length <= 1);
        }
    });
}

function ligarItem(item) {
    const profissional = item.querySelector('.profissional-select');
    const procedimento = item.querySelector('.procedimento-select');
    const remover = item.querySelector('.remover-servico');

    if (profissional) {
        profissional.addEventListener('change', function () {
            filtrarProcedimentos(item);
        });
    }
    if (procedimento) {
        procedimento.addEventListener('change', function () {
            preencherProcedimento(item, this.options[this.selectedIndex] || null);
        });
    }
    if (remover) {
        remover.addEventListener('click', function () {
            if (container.querySelectorAll('.servico-item').length <= 1) {
                return;
            }
            item.remove();
            atualizarNumeros();
            atualizarTotal();
        });
    }

    item.querySelectorAll('.valor-input').forEach(function (input) {
        input.addEventListener('input', atualizarTotal);
    });

    filtrarProcedimentos(item);
}

if (addButton && container) {
    addButton.addEventListener('click', function () {
        const primeiro = container.querySelector('.servico-item');
        if (!primeiro) {
            return;
        }

        const novo = primeiro.cloneNode(true);
        novo.querySelectorAll('input, textarea, select').forEach(function (campo) {
            campo.value = '';
        });
        container.appendChild(novo);
        ligarItem(novo);
        atualizarNumeros();
        atualizarTotal();
    });
}

container.querySelectorAll('.servico-item').forEach(ligarItem);
atualizarNumeros();
atualizarTotal();
</script>
