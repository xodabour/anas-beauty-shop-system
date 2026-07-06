<?php
require_once __DIR__ . '/../Models/Agendamento.php';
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
    private Agendamento $agendamentoModel;
    private Cliente $clienteModel;
    private Profissional $profissionalModel;
    private Procedimento $procedimentoModel;
    private ConfiguracaoService $configuracaoService;

    public function __construct(PDO $pdo)
    {
        $this->agendamentoModel = new Agendamento($pdo);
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

        if ($this->configuracaoService->conflitaComAgendamentos($horaInicio, $horaFim, $agendamentos, $horario, $ignoreAgendamentoId)) {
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
        $procedimento = $this->procedimentoModel->find((int)($dados['procedimento_id'] ?? 0));
        if (!$procedimento || empty($procedimento['ativo'])) {
            throw new EntidadeInativaException('Procedimento invalido ou inativo.');
        }

        $duracao = (int)($dados['duracao'] ?? $procedimento['duracao_minutos']);
        $this->validarEntidades($dados);
        $this->validarProfissionalProcedimento((int)($dados['profissional_id'] ?? 0), (int)($dados['procedimento_id'] ?? 0));
        $this->verificarDisponibilidade((int)($dados['profissional_id'] ?? 0), $dados['data'], $dados['hora_inicio'], $duracao);

        $valor = $this->normalizarValorAgendamento($dados['valor'] ?? '', (float)$procedimento['valor']);

        return $this->agendamentoModel->create([
            'cliente_id' => (int)($dados['cliente_id'] ?? 0),
            'profissional_id' => (int)($dados['profissional_id'] ?? 0),
            'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
            'status_id' => (int)($dados['status_id'] ?? $this->agendamentoModel->statusIdPadraoOuPrimeiro()),
            'data' => $dados['data'],
            'hora_inicio' => $dados['hora_inicio'],
            'hora_fim' => $this->calcularHoraFim($dados['hora_inicio'], $duracao),
            'valor' => $valor,
            'observacoes' => $dados['observacoes'] ?? '',
        ]);
    }

    public function editarAgendamento(int $id, array $dados): void
    {
        $agendamento = $this->agendamentoModel->find($id);
        if (!$agendamento) {
            throw new AgendamentoInvalidoException('Agendamento nao encontrado.');
        }

        $procedimento = $this->procedimentoModel->find((int)($dados['procedimento_id'] ?? $agendamento['procedimento_id']));
        if (!$procedimento || empty($procedimento['ativo'])) {
            throw new EntidadeInativaException('Procedimento invalido ou inativo.');
        }

        $valor = $this->normalizarValorAgendamento($dados['valor'] ?? '', (float)$procedimento['valor']);

        $dadosCompletos = [
            'cliente_id' => (int)($dados['cliente_id'] ?? $agendamento['cliente_id']),
            'profissional_id' => (int)($dados['profissional_id'] ?? $agendamento['profissional_id']),
            'procedimento_id' => (int)($dados['procedimento_id'] ?? $agendamento['procedimento_id']),
            'status_id' => (int)($dados['status_id'] ?? $agendamento['status_id']),
            'data' => $dados['data'] ?? $agendamento['data'],
            'hora_inicio' => $dados['hora_inicio'] ?? $agendamento['hora_inicio'],
            'valor' => $valor,
            'observacoes' => $dados['observacoes'] ?? $agendamento['observacoes'],
        ];

        $duracao = (int)($dados['duracao'] ?? $procedimento['duracao_minutos']);
        $this->validarEntidades($dadosCompletos);
        $this->validarProfissionalProcedimento((int)$dadosCompletos['profissional_id'], (int)$dadosCompletos['procedimento_id']);
        $this->verificarDisponibilidade((int)$dadosCompletos['profissional_id'], $dadosCompletos['data'], $dadosCompletos['hora_inicio'], $duracao, $id);

        $dadosCompletos['hora_fim'] = $this->calcularHoraFim($dadosCompletos['hora_inicio'], $duracao);
        $this->agendamentoModel->update($id, $dadosCompletos);
    }

    public function cancelarAgendamento(int $id): void
    {
        $agendamento = $this->agendamentoModel->find($id);
        if (!$agendamento) {
            throw new AgendamentoInvalidoException('Agendamento nao encontrado.');
        }

        $this->agendamentoModel->cancel($id);
    }

    public function listarAgendaHoje(): array
    {
        return $this->agendamentoModel->listarHoje();
    }

    public function listarAgendaSemana(): array
    {
        return $this->agendamentoModel->listarSemana();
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

    private function validarEntidades(array $dados): void
    {
        $profissional = $this->profissionalModel->find((int)($dados['profissional_id'] ?? 0));
        if (!$profissional || empty($profissional['ativo'])) {
            throw new EntidadeInativaException('Profissional invalido ou inativo.');
        }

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
}
