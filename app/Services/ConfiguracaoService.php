<?php
require_once __DIR__ . '/../Models/Configuracao.php';
require_once __DIR__ . '/../Models/HorarioConfiguracao.php';
require_once __DIR__ . '/../Models/Feriado.php';
require_once __DIR__ . '/../Models/NotificacaoConfiguracao.php';
require_once __DIR__ . '/../Models/Agendamento.php';

class ConfiguracaoService
{
    private Configuracao $configuracaoModel;
    private HorarioConfiguracao $horarioModel;
    private Feriado $feriadoModel;
    private NotificacaoConfiguracao $notificacaoModel;
    private Agendamento $agendamentoModel;

    public function __construct(PDO $pdo)
    {
        $this->configuracaoModel = new Configuracao($pdo);
        $this->horarioModel = new HorarioConfiguracao($pdo);
        $this->feriadoModel = new Feriado($pdo);
        $this->notificacaoModel = new NotificacaoConfiguracao($pdo);
        $this->agendamentoModel = new Agendamento($pdo);
    }

    public function carregarConfiguracoes(): array
    {
        return [
            'geral' => $this->configuracaoModel->findPrimeira() ?: $this->configuracaoPadrao(),
            'horarios' => $this->horariosComPadrao(),
            'feriados' => $this->feriadoModel->all(),
            'notificacoes' => $this->notificacaoModel->findPrimeira() ?: $this->notificacaoPadrao(),
        ];
    }

    public function atualizarConfiguracoes(string $tipo, array $dados): void
    {
        if ($tipo === 'geral') {
            $config = $this->configuracaoModel->findPrimeira();
            if ($config) {
                $this->configuracaoModel->atualizarGeral((int)$config['id'], $this->sanitizarGeral($dados));
            }
            return;
        }

        if ($tipo === 'horarios') {
            foreach (($dados['horarios'] ?? []) as $dia => $horario) {
                $this->horarioModel->salvarDia((int)$dia, $this->sanitizarHorario($horario));
            }
            return;
        }

        if ($tipo === 'notificacoes') {
            $this->notificacaoModel->salvar($dados);
        }
    }

    public function criarFeriado(array $dados): int
    {
        return $this->feriadoModel->create($this->sanitizarFeriado($dados));
    }

    public function atualizarFeriado(int $id, array $dados): void
    {
        $this->feriadoModel->update($id, $this->sanitizarFeriado($dados));
    }

    public function removerFeriado(int $id): void
    {
        $this->feriadoModel->delete($id);
    }

    public function verificarFeriado(string $data): ?array
    {
        return $this->feriadoModel->findPorData($data);
    }

    public function verificarExpediente(string $data, string $horaInicio, int $duracao): array
    {
        $horario = $this->horarioPorData($data);
        if (empty($horario['aberto'])) {
            return ['ok' => false, 'motivo' => 'O salao esta fechado neste dia.'];
        }

        if ($this->verificarFeriado($data)) {
            return ['ok' => false, 'motivo' => 'Nao e possivel agendar em feriado.'];
        }

        if (!$this->horarioRespeitaIntervalo($data, $horaInicio)) {
            return ['ok' => false, 'motivo' => 'O horario nao respeita o intervalo configurado.'];
        }

        $inicio = strtotime($horaInicio);
        $fim = strtotime($this->calcularHoraFim($horaInicio, $duracao));
        $expedienteInicio = strtotime($horario['hora_inicio'] ?? '');
        $expedienteFim = strtotime($horario['hora_fim'] ?? '');

        if (!$inicio || !$fim || !$expedienteInicio || !$expedienteFim || $inicio < $expedienteInicio || $fim > $expedienteFim) {
            return ['ok' => false, 'motivo' => 'O horario esta fora do expediente configurado.'];
        }

        if ($this->conflitaComAlmoco($horario, $horaInicio, $this->calcularHoraFim($horaInicio, $duracao))) {
            return ['ok' => false, 'motivo' => 'O horario entra em conflito com o intervalo de almoco.'];
        }

        return ['ok' => true, 'motivo' => null, 'horario' => $horario];
    }

    public function calcularHorariosDisponiveis(int $profissionalId, string $data, int $duracao, ?int $ignoreAgendamentoId = null): array
    {
        $horario = $this->horarioPorData($data);
        if (empty($horario['aberto']) || $this->verificarFeriado($data) || empty($horario['hora_inicio']) || empty($horario['hora_fim'])) {
            return [];
        }

        $disponiveis = [];
        $intervalo = max(5, (int)($horario['intervalo_agendamentos'] ?? 30));
        $inicio = DateTime::createFromFormat('H:i:s', $horario['hora_inicio']);
        $fimExpediente = DateTime::createFromFormat('H:i:s', $horario['hora_fim']);

        if (!$inicio || !$fimExpediente) {
            return [];
        }

        $agendamentos = $this->agendamentoModel->listarPorProfissional($profissionalId, $data);

        while ($inicio < $fimExpediente) {
            $hora = $inicio->format('H:i');
            $horaFim = $this->calcularHoraFim($hora, $duracao);
            $resultado = $this->verificarExpediente($data, $hora, $duracao);

            if (!empty($resultado['ok']) && !$this->conflitaComAgendamentos($hora, $horaFim, $agendamentos, $horario, $ignoreAgendamentoId)) {
                $disponiveis[] = $hora;
            }

            $inicio = $inicio->modify('+' . $intervalo . ' minutes');
        }

        return $disponiveis;
    }

    public function horarioPorData(string $data): array
    {
        $date = DateTime::createFromFormat('Y-m-d', $data);
        $diaSemana = $date ? (int)$date->format('w') : 0;
        return $this->horarioModel->findPorDia($diaSemana) ?: $this->horarioPadrao($diaSemana);
    }

    public function horarioRespeitaIntervalo(string $data, string $horaInicio): bool
    {
        $horario = $this->horarioPorData($data);
        $intervalo = max(5, (int)($horario['intervalo_agendamentos'] ?? 30));
        $base = strtotime($horario['hora_inicio'] ?? '');
        $hora = strtotime($horaInicio);

        if (!$base || !$hora || $hora < $base) {
            return false;
        }

        return ((int)(($hora - $base) / 60)) % $intervalo === 0;
    }

    public function conflitaComAgendamentos(string $horaInicio, string $horaFim, array $agendamentos, array $horario, ?int $ignoreAgendamentoId = null): bool
    {
        $limpeza = max(0, (int)($horario['tempo_limpeza'] ?? 0));
        $inicio = strtotime($horaInicio);
        $fimComLimpeza = strtotime($horaFim . ' +' . $limpeza . ' minutes');

        foreach ($agendamentos as $agendamento) {
            if ($ignoreAgendamentoId !== null && (int)$agendamento['id'] === $ignoreAgendamentoId) {
                continue;
            }

            $inicioExistente = strtotime($agendamento['hora_inicio']);
            $fimExistenteComLimpeza = strtotime($agendamento['hora_fim'] . ' +' . $limpeza . ' minutes');

            if ($inicio < $fimExistenteComLimpeza && $fimComLimpeza > $inicioExistente) {
                return true;
            }
        }

        return false;
    }

    public function configuracaoPadrao(): array
    {
        return [
            'nome_salao' => "Ana's Beauty Shop",
            'telefone' => '',
            'whatsapp' => '',
            'email' => '',
            'endereco' => '',
            'cidade' => '',
            'estado' => '',
            'cep' => '',
            'instagram' => '',
            'facebook' => '',
            'logo' => '',
            'cor_primaria' => '#EC4899',
            'cor_secundaria' => '#F5C2D3',
        ];
    }

    public function notificacaoPadrao(): array
    {
        return [
            'lembrar_cliente' => 1,
            'horas_antes' => 24,
            'lembrar_profissional' => 1,
            'email_ativo' => 0,
            'whatsapp_ativo' => 0,
        ];
    }

    private function horariosComPadrao(): array
    {
        $horarios = [];
        foreach ($this->horarioModel->all() as $horario) {
            $horarios[(int)$horario['dia_semana']] = $horario;
        }

        for ($dia = 0; $dia <= 6; $dia++) {
            if (!isset($horarios[$dia])) {
                $horarios[$dia] = $this->horarioPadrao($dia);
            }
        }

        ksort($horarios);
        return $horarios;
    }

    private function horarioPadrao(int $diaSemana): array
    {
        if ($diaSemana === 0) {
            return [
                'dia_semana' => 0,
                'aberto' => 0,
                'hora_inicio' => null,
                'hora_fim' => null,
                'almoco_inicio' => null,
                'almoco_fim' => null,
                'intervalo_agendamentos' => 30,
                'tempo_limpeza' => 0,
            ];
        }

        return [
            'dia_semana' => $diaSemana,
            'aberto' => 1,
            'hora_inicio' => '08:00:00',
            'hora_fim' => $diaSemana === 6 ? '12:00:00' : '18:00:00',
            'almoco_inicio' => $diaSemana === 6 ? null : '12:00:00',
            'almoco_fim' => $diaSemana === 6 ? null : '13:00:00',
            'intervalo_agendamentos' => 30,
            'tempo_limpeza' => 0,
        ];
    }

    private function sanitizarGeral(array $dados): array
    {
        $corPrimaria = trim($dados['cor_primaria'] ?? '#EC4899');
        $corSecundaria = trim($dados['cor_secundaria'] ?? '#F5C2D3');

        return [
            'nome_salao' => trim($dados['nome_salao'] ?? ''),
            'telefone' => trim($dados['telefone'] ?? ''),
            'whatsapp' => trim($dados['whatsapp'] ?? ''),
            'email' => trim($dados['email'] ?? ''),
            'endereco' => trim($dados['endereco'] ?? ''),
            'cidade' => trim($dados['cidade'] ?? ''),
            'estado' => trim($dados['estado'] ?? ''),
            'cep' => trim($dados['cep'] ?? ''),
            'instagram' => trim($dados['instagram'] ?? ''),
            'facebook' => trim($dados['facebook'] ?? ''),
            'cor_primaria' => preg_match('/^#[0-9A-Fa-f]{6}$/', $corPrimaria) ? $corPrimaria : '#EC4899',
            'cor_secundaria' => preg_match('/^#[0-9A-Fa-f]{6}$/', $corSecundaria) ? $corSecundaria : '#F5C2D3',
        ];
    }

    private function sanitizarHorario(array $dados): array
    {
        return [
            'aberto' => !empty($dados['aberto']),
            'hora_inicio' => $this->normalizarHora($dados['hora_inicio'] ?? null),
            'hora_fim' => $this->normalizarHora($dados['hora_fim'] ?? null),
            'almoco_inicio' => $this->normalizarHora($dados['almoco_inicio'] ?? null),
            'almoco_fim' => $this->normalizarHora($dados['almoco_fim'] ?? null),
            'intervalo_agendamentos' => max(5, (int)($dados['intervalo_agendamentos'] ?? 30)),
            'tempo_limpeza' => max(0, (int)($dados['tempo_limpeza'] ?? 0)),
        ];
    }

    private function sanitizarFeriado(array $dados): array
    {
        return [
            'data' => $dados['data'] ?? date('Y-m-d'),
            'descricao' => trim($dados['descricao'] ?? ''),
            'recorrente' => !empty($dados['recorrente']),
        ];
    }

    private function normalizarHora(?string $hora): ?string
    {
        $hora = trim((string)$hora);
        if ($hora === '') {
            return null;
        }

        $date = DateTime::createFromFormat('H:i', $hora) ?: DateTime::createFromFormat('H:i:s', $hora);
        return $date ? $date->format('H:i:s') : null;
    }

    private function calcularHoraFim(string $horaInicio, int $duracao): string
    {
        $inicio = DateTime::createFromFormat('H:i', $horaInicio) ?: DateTime::createFromFormat('H:i:s', $horaInicio);
        if (!$inicio) {
            return '00:00:00';
        }

        return $inicio->modify('+' . $duracao . ' minutes')->format('H:i:s');
    }

    private function conflitaComAlmoco(array $horario, string $horaInicio, string $horaFim): bool
    {
        if (empty($horario['almoco_inicio']) || empty($horario['almoco_fim'])) {
            return false;
        }

        $inicio = strtotime($horaInicio);
        $fim = strtotime($horaFim);
        $almocoInicio = strtotime($horario['almoco_inicio']);
        $almocoFim = strtotime($horario['almoco_fim']);

        return $inicio < $almocoFim && $fim > $almocoInicio;
    }
}
