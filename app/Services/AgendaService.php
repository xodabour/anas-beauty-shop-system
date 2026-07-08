<?php
require_once __DIR__ . '/../Models/Agendamento.php';
require_once __DIR__ . '/../Models/AgendamentoItem.php';
require_once __DIR__ . '/../Models/Cliente.php';
require_once __DIR__ . '/../Models/Profissional.php';
require_once __DIR__ . '/../Models/Procedimento.php';
require_once __DIR__ . '/ConfiguracaoService.php';

class AgendaException extends Exception {}
class AgendamentoInvalidoException extends AgendaException {}
class HorarioIndisponivelException extends AgendaException {}
class ExpedienteInvalidoException extends AgendaException {}
class AlmocoInvalidoException extends AgendaException {}
class DataPassadaException extends AgendaException {}
class EntidadeInativaException extends AgendaException {}

class AgendaService
{
    private PDO $pdo;
    private Agendamento $agendamentoModel;
    private AgendamentoItem $itemModel;
    private Cliente $clienteModel;
    private Profissional $profissionalModel;
    private Procedimento $procedimentoModel;
    private ConfiguracaoService $configuracaoService;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->agendamentoModel = new Agendamento($pdo);
        $this->itemModel = new AgendamentoItem($pdo);
        $this->clienteModel = new Cliente($pdo);
        $this->profissionalModel = new Profissional($pdo);
        $this->procedimentoModel = new Procedimento($pdo);
        $this->configuracaoService = new ConfiguracaoService($pdo);
    }

    public function listarPorData(string $data): array
    {
        return $this->agendamentoModel->listarPorDataComDetalhes($data);
    }

    public function listarPorProfissional(int $profissionalId, string $data): array
    {
        return $this->agendamentoModel->listarPorProfissional($profissionalId, $data);
    }

    public function buscarPorId(int $id): ?array
    {
        return $this->agendamentoModel->findComDetalhes($id);
    }

    public function verificarDisponibilidade(int $profissionalId, string $data, string $horaInicio, int $duracao, ?int $ignoreAgendamentoId = null): bool
    {
        $this->validarBase($profissionalId, $data, $horaInicio, $duracao);

        $horaFim = $this->calcularHoraFim($horaInicio, $duracao);
        $horario = $this->configuracaoService->horarioPorData($data);
        $agendamentos = $this->agendamentoModel->listarPorProfissional($profissionalId, $data);
        if ($ignoreAgendamentoId !== null) {
            $agendamentos = array_filter($agendamentos, static function ($agendamento) use ($ignoreAgendamentoId) {
                return (int)($agendamento['agendamento_id'] ?? $agendamento['id'] ?? 0) !== $ignoreAgendamentoId;
            });
        }

        if ($this->configuracaoService->conflitaComAgendamentos($horaInicio, $horaFim, $agendamentos, $horario, null)) {
            throw new HorarioIndisponivelException('Este horario ja esta ocupado para o profissional.');
        }

        return true;
    }

    public function calcularHoraFim(string $horaInicio, int $duracao): string
    {
        $inicio = DateTime::createFromFormat('H:i', $horaInicio) ?: DateTime::createFromFormat('H:i:s', $horaInicio);
        if (!$inicio) {
            throw new AgendamentoInvalidoException('Hora inicial invalida.');
        }

        return $inicio->modify('+' . $duracao . ' minutes')->format('H:i:s');
    }

    public function criarAgendamento(array $dados): int
    {
        $statusId = (int)($dados['status_id'] ?? $this->agendamentoModel->statusIdPadraoOuPrimeiro());
        $itens = $this->prepararItens($dados, $statusId);

        if (!$this->itemModel->tabelaExiste()) {
            if (count($itens) > 1) {
                throw new AgendamentoInvalidoException('Execute a migration de multiplos servicos antes de criar agendamentos com mais de um item.');
            }
            return $this->criarAgendamentoLegado($dados, $itens[0], $statusId);
        }

        $this->validarEntidadesGerais($dados);
        $this->validarItens($itens, (string)$dados['data']);

        $this->pdo->beginTransaction();
        try {
            $primeiro = $itens[0];
            $valorTotal = $this->somarItens($itens);
            $agendamentoId = $this->agendamentoModel->create([
                'cliente_id' => (int)($dados['cliente_id'] ?? 0),
                'profissional_id' => (int)$primeiro['profissional_id'],
                'procedimento_id' => (int)$primeiro['procedimento_id'],
                'status_id' => $statusId,
                'data' => $dados['data'],
                'hora_inicio' => $primeiro['hora_inicio'],
                'hora_fim' => $primeiro['hora_fim'],
                'valor' => (float)$primeiro['valor'],
                'valor_total' => $valorTotal,
                'observacoes' => $dados['observacoes'] ?? '',
            ]);

            foreach ($itens as $index => $item) {
                $item['agendamento_id'] = $agendamentoId;
                $item['ordem'] = $index + 1;
                $this->itemModel->criar($item);
            }

            $this->agendamentoModel->atualizarValorTotal($agendamentoId, $valorTotal);
            $this->pdo->commit();

            return $agendamentoId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function editarAgendamento(int $id, array $dados): void
    {
        $agendamento = $this->agendamentoModel->find($id);
        if (!$agendamento) {
            throw new AgendamentoInvalidoException('Agendamento nao encontrado.');
        }

        $statusId = (int)($dados['status_id'] ?? $agendamento['status_id']);
        $dadosCompletos = [
            'cliente_id' => (int)($dados['cliente_id'] ?? $agendamento['cliente_id']),
            'data' => $dados['data'] ?? $agendamento['data'],
            'observacoes' => $dados['observacoes'] ?? $agendamento['observacoes'],
            'status_id' => $statusId,
            'itens' => $dados['itens'] ?? null,
            'profissional_id' => $dados['profissional_id'] ?? $agendamento['profissional_id'],
            'procedimento_id' => $dados['procedimento_id'] ?? $agendamento['procedimento_id'],
            'hora_inicio' => $dados['hora_inicio'] ?? $agendamento['hora_inicio'],
            'duracao' => $dados['duracao'] ?? null,
            'valor' => $dados['valor'] ?? $agendamento['valor'],
        ];
        $itens = $this->prepararItens($dadosCompletos, $statusId);

        if (!$this->itemModel->tabelaExiste()) {
            if (count($itens) > 1) {
                throw new AgendamentoInvalidoException('Execute a migration de multiplos servicos antes de salvar varios itens.');
            }
            $this->editarAgendamentoLegado($id, $dadosCompletos, $itens[0], $statusId);
            return;
        }

        $this->validarEntidadesGerais($dadosCompletos);
        $this->validarItens($itens, (string)$dadosCompletos['data'], $id);

        $this->pdo->beginTransaction();
        try {
            $primeiro = $itens[0];
            $valorTotal = $this->somarItens($itens);
            $this->agendamentoModel->update($id, [
                'cliente_id' => (int)$dadosCompletos['cliente_id'],
                'profissional_id' => (int)$primeiro['profissional_id'],
                'procedimento_id' => (int)$primeiro['procedimento_id'],
                'status_id' => $statusId,
                'data' => $dadosCompletos['data'],
                'hora_inicio' => $primeiro['hora_inicio'],
                'hora_fim' => $primeiro['hora_fim'],
                'valor' => (float)$primeiro['valor'],
                'valor_total' => $valorTotal,
                'observacoes' => $dadosCompletos['observacoes'] ?? '',
            ]);

            $this->itemModel->excluirPorAgendamento($id);
            foreach ($itens as $index => $item) {
                $item['agendamento_id'] = $id;
                $item['ordem'] = $index + 1;
                $this->itemModel->criar($item);
            }

            $this->agendamentoModel->atualizarValorTotal($id, $valorTotal);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function cancelarAgendamento(int $id): void
    {
        if (!$this->agendamentoModel->find($id)) {
            throw new AgendamentoInvalidoException('Agendamento nao encontrado.');
        }

        $this->agendamentoModel->cancel($id);
    }

    public function concluirAgendamento(int $id): void
    {
        if (!$this->agendamentoModel->find($id)) {
            throw new AgendamentoInvalidoException('Agendamento nao encontrado.');
        }

        $this->agendamentoModel->concluir($id);
    }

    public function listarAgendaHoje(): array
    {
        return $this->agendamentoModel->listarHoje();
    }

    public function listarAgendaSemana(): array
    {
        return $this->agendamentoModel->listarSemana();
    }

    private function criarAgendamentoLegado(array $dados, array $item, int $statusId): int
    {
        $this->validarEntidadesGerais($dados);
        $this->validarItens([$item], (string)$dados['data']);

        return $this->agendamentoModel->create([
            'cliente_id' => (int)($dados['cliente_id'] ?? 0),
            'profissional_id' => (int)$item['profissional_id'],
            'procedimento_id' => (int)$item['procedimento_id'],
            'status_id' => $statusId,
            'data' => $dados['data'],
            'hora_inicio' => $item['hora_inicio'],
            'hora_fim' => $item['hora_fim'],
            'valor' => (float)$item['valor'],
            'observacoes' => $dados['observacoes'] ?? '',
        ]);
    }

    private function editarAgendamentoLegado(int $id, array $dados, array $item, int $statusId): void
    {
        $this->validarEntidadesGerais($dados);
        $this->validarItens([$item], (string)$dados['data'], $id);

        $this->agendamentoModel->update($id, [
            'cliente_id' => (int)($dados['cliente_id'] ?? 0),
            'profissional_id' => (int)$item['profissional_id'],
            'procedimento_id' => (int)$item['procedimento_id'],
            'status_id' => $statusId,
            'data' => $dados['data'],
            'hora_inicio' => $item['hora_inicio'],
            'hora_fim' => $item['hora_fim'],
            'valor' => (float)$item['valor'],
            'observacoes' => $dados['observacoes'] ?? '',
        ]);
    }

    private function prepararItens(array $dados, int $statusId): array
    {
        $itensOriginais = $dados['itens'] ?? null;
        if (!is_array($itensOriginais) || empty($itensOriginais)) {
            $itensOriginais = [[
                'profissional_id' => $dados['profissional_id'] ?? 0,
                'procedimento_id' => $dados['procedimento_id'] ?? 0,
                'hora_inicio' => $dados['hora_inicio'] ?? '',
                'duracao_minutos' => $dados['duracao_minutos'] ?? $dados['duracao'] ?? 0,
                'valor' => $dados['valor'] ?? '',
                'observacoes' => $dados['observacoes_item'] ?? '',
                'status_id' => $statusId,
            ]];
        }

        $itens = [];
        foreach ($itensOriginais as $index => $item) {
            $procedimento = $this->procedimentoModel->find((int)($item['procedimento_id'] ?? 0));
            $duracao = (int)($item['duracao_minutos'] ?? $item['duracao'] ?? ($procedimento['duracao_minutos'] ?? 0));
            $horaInicio = trim((string)($item['hora_inicio'] ?? ''));
            $valor = $this->normalizarValorAgendamento($item['valor'] ?? '', (float)($procedimento['valor'] ?? 0));

            $itens[] = [
                'profissional_id' => (int)($item['profissional_id'] ?? 0),
                'procedimento_id' => (int)($item['procedimento_id'] ?? 0),
                'status_id' => (int)($item['status_id'] ?? $statusId),
                'hora_inicio' => $horaInicio,
                'hora_fim' => $this->calcularHoraFim($horaInicio, $duracao),
                'duracao_minutos' => $duracao,
                'valor' => $valor,
                'ordem' => $index + 1,
                'observacoes' => trim((string)($item['observacoes'] ?? $item['observacoes_item'] ?? '')),
            ];
        }

        if (empty($itens)) {
            throw new AgendamentoInvalidoException('Informe ao menos um servico.');
        }

        return $itens;
    }

    private function validarItens(array $itens, string $data, ?int $ignoreAgendamentoId = null): void
    {
        $ocupacaoLocal = [];
        foreach ($itens as $item) {
            $procedimento = $this->procedimentoModel->find((int)$item['procedimento_id']);
            if (!$procedimento || empty($procedimento['ativo'])) {
                throw new EntidadeInativaException('Procedimento invalido ou inativo.');
            }

            $profissionalId = (int)$item['profissional_id'];
            $this->validarBase($profissionalId, $data, $item['hora_inicio'], (int)$item['duracao_minutos']);
            $this->validarProfissionalProcedimento($profissionalId, (int)$item['procedimento_id']);
            $this->verificarDisponibilidade($profissionalId, $data, $item['hora_inicio'], (int)$item['duracao_minutos'], $ignoreAgendamentoId);

            $chave = $profissionalId . '|' . $data;
            foreach ($ocupacaoLocal[$chave] ?? [] as $periodo) {
                if ($this->periodosConflitam($item['hora_inicio'], $item['hora_fim'], $periodo['inicio'], $periodo['fim'])) {
                    throw new HorarioIndisponivelException('Dois servicos do mesmo agendamento conflitam para o profissional.');
                }
            }
            $ocupacaoLocal[$chave][] = ['inicio' => $item['hora_inicio'], 'fim' => $item['hora_fim']];
        }
    }

    private function validarBase(int $profissionalId, string $data, string $horaInicio, int $duracao): void
    {
        if ($duracao <= 0) {
            throw new AgendamentoInvalidoException('A duracao deve ser maior que zero.');
        }

        $dataAtual = new DateTime('today');
        $dataAgendamento = DateTime::createFromFormat('Y-m-d', $data);
        if (!$dataAgendamento || $dataAgendamento->format('Y-m-d') !== $data) {
            throw new AgendamentoInvalidoException('Data invalida.');
        }

        if ($dataAgendamento < $dataAtual) {
            throw new DataPassadaException('Nao e possivel agendar em data passada.');
        }

        if ($dataAgendamento == $dataAtual && $this->horaEmPassado($horaInicio)) {
            throw new DataPassadaException('Nao e possivel agendar em horario passado.');
        }

        $this->validarAntecedencia($data, $horaInicio);

        $expediente = $this->configuracaoService->verificarExpediente($data, $horaInicio, $duracao, $profissionalId);
        if (empty($expediente['ok'])) {
            throw new ExpedienteInvalidoException($expediente['motivo'] ?? 'Horario indisponivel.');
        }

        $profissional = $this->profissionalModel->find($profissionalId);
        if (!$profissional || empty($profissional['ativo'])) {
            throw new EntidadeInativaException('Profissional invalido ou inativo.');
        }
    }

    private function validarEntidadesGerais(array $dados): void
    {
        $cliente = $this->clienteModel->find((int)($dados['cliente_id'] ?? 0));
        if (!$cliente || empty($cliente['ativo'])) {
            throw new EntidadeInativaException('Cliente invalido ou inativo.');
        }
    }

    private function validarProfissionalProcedimento(int $profissionalId, int $procedimentoId): void
    {
        if (!$this->profissionalModel->executaProcedimento($profissionalId, $procedimentoId)) {
            throw new AgendamentoInvalidoException('O profissional selecionado nao esta habilitado para realizar este procedimento.');
        }
    }

    private function horaEmPassado(string $hora): bool
    {
        $agora = new DateTime('now');
        $horaAtual = DateTime::createFromFormat('H:i:s', $agora->format('H:i:s'));
        $horaAgendamento = DateTime::createFromFormat('H:i:s', strlen($hora) === 5 ? $hora . ':00' : $hora);
        if (!$horaAgendamento) {
            return true;
        }

        return $horaAgendamento < $horaAtual;
    }

    private function validarAntecedencia(string $data, string $horaInicio): void
    {
        $regras = $this->configuracaoService->regrasAgenda();
        $inicio = DateTime::createFromFormat('Y-m-d H:i', $data . ' ' . substr($horaInicio, 0, 5));
        if (!$inicio) {
            throw new AgendamentoInvalidoException('Data ou hora invalida.');
        }

        $agora = new DateTime('now');
        $minimo = (clone $agora)->modify('+' . (int)$regras['antecedencia_minima_horas'] . ' hours');
        $maximo = (clone $agora)->modify('+' . (int)$regras['antecedencia_maxima_dias'] . ' days');

        if ($inicio < $minimo) {
            throw new DataPassadaException('Este horario nao respeita a antecedencia minima para agendamento.');
        }

        if ($inicio > $maximo) {
            throw new AgendamentoInvalidoException('Este horario ultrapassa a antecedencia maxima permitida.');
        }
    }

    private function normalizarValorAgendamento($valor, float $valorPadrao): float
    {
        if (is_string($valor)) {
            $valor = trim($valor);
            if ($valor === '') {
                return $valorPadrao;
            }

            if (str_contains($valor, ',')) {
                $valor = str_replace('.', '', $valor);
                $valor = str_replace(',', '.', $valor);
            }
        }

        if (!is_numeric($valor)) {
            throw new AgendamentoInvalidoException('O valor deve ser um numero valido.');
        }

        $valorNumerico = round((float)$valor, 2);
        if ($valorNumerico < 0) {
            throw new AgendamentoInvalidoException('O valor nao pode ser negativo.');
        }

        return $valorNumerico;
    }

    private function somarItens(array $itens): float
    {
        return round(array_reduce($itens, static fn($total, $item) => $total + (float)($item['valor'] ?? 0), 0.0), 2);
    }

    private function periodosConflitam(string $inicioA, string $fimA, string $inicioB, string $fimB): bool
    {
        $aInicio = strtotime($inicioA);
        $aFim = strtotime($fimA);
        $bInicio = strtotime($inicioB);
        $bFim = strtotime($fimB);

        if (!$aInicio || !$aFim || !$bInicio || !$bFim) {
            return false;
        }

        return $aInicio < $bFim && $aFim > $bInicio;
    }
}
