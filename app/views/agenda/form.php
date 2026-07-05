<?php
$flashError = getFlash('error');
$agendamento = $agendamento ?? null;
$clientes = $clientes ?? [];
$profissionais = $profissionais ?? [];
$procedimentos = $procedimentos ?? [];
$mode = $mode ?? 'create';
$dataSelecionada = $dataSelecionada ?? date('Y-m-d');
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
                <label class="mb-1 block text-sm font-medium text-slate-700">Profissional</label>
                <select name="profissional_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                    <option value="">Selecione</option>
                    <?php foreach ($profissionais as $profissional): ?>
                        <option value="<?= (int)$profissional['id'] ?>" <?= ((int)($agendamento['profissional_id'] ?? 0) === (int)$profissional['id']) ? 'selected' : '' ?>><?= htmlspecialchars($profissional['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Procedimento</label>
            <select name="procedimento_id" id="procedimento_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
                <option value="">Selecione</option>
                <?php foreach ($procedimentos as $procedimento): ?>
                    <option value="<?= (int)$procedimento['id'] ?>" data-duracao="<?= (int)$procedimento['duracao_minutos'] ?>" data-valor="<?= htmlspecialchars((string)$procedimento['valor'], ENT_QUOTES, 'UTF-8') ?>" <?= ((int)($agendamento['procedimento_id'] ?? 0) === (int)$procedimento['id']) ? 'selected' : '' ?>><?= htmlspecialchars($procedimento['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Data</label>
                <input type="date" name="data" value="<?= htmlspecialchars($agendamento['data'] ?? $dataSelecionada, ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Hora inicial</label>
                <input type="time" name="hora_inicio" value="<?= htmlspecialchars($agendamento['hora_inicio'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Duração (minutos)</label>
                <input type="number" name="duracao" id="duracao" min="1" value="<?= (int)($agendamento['duracao_minutos'] ?? $agendamento['duracao'] ?? 0) ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Valor</label>
                <input type="text" name="valor" id="valor" value="<?= htmlspecialchars($agendamento['valor'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Observações</label>
            <textarea name="observacoes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200"><?= htmlspecialchars($agendamento['observacoes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-pink-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
            <a href="agenda.php?data=<?= urlencode($dataSelecionada) ?>" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Voltar</a>
        </div>
    </form>
</section>

<script>
const select = document.getElementById('procedimento_id');
const duracaoInput = document.getElementById('duracao');
const valorInput = document.getElementById('valor');

if (select) {
    select.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];
        if (!option) {
            return;
        }

        const duracao = option.getAttribute('data-duracao') || '';
        const valor = option.getAttribute('data-valor') || '';

        if (duracaoInput) {
            duracaoInput.value = duracao;
        }

        if (valorInput) {
            valorInput.value = valor;
        }
    });
}
</script>
