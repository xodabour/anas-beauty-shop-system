<?php
require_once __DIR__ . '/../Models/Configuracao.php';
require_once __DIR__ . '/../Models/HorarioConfiguracao.php';
require_once __DIR__ . '/../Models/Feriado.php';
require_once __DIR__ . '/../Models/AgendaBloqueio.php';
require_once __DIR__ . '/../Models/NotificacaoConfiguracao.php';
require_once __DIR__ . '/../Models/Agendamento.php';
require_once __DIR__ . '/../Models/Profissional.php';

class ConfiguracaoService
{
    private Configuracao $configuracaoModel;
    private HorarioConfiguracao $horarioModel;
    private Feriado $feriadoModel;
    private AgendaBloqueio $bloqueioModel;
    private NotificacaoConfiguracao $notificacaoModel;
    private Agendamento $agendamentoModel;
    private Profissional $profissionalModel;

    public function __construct(PDO $pdo)
    {
        $this->configuracaoModel = new Configuracao($pdo);
        $this->horarioModel = new HorarioConfiguracao($pdo);
        $this->feriadoModel = new Feriado($pdo);
        $this->bloqueioModel = new AgendaBloqueio($pdo);
        $this->notificacaoModel = new NotificacaoConfiguracao($pdo);
        $this->agendamentoModel = new Agendamento($pdo);
        $this->profissionalModel = new Profissional($pdo);
    }

    public function carregarConfiguracoes(): array
    {
        return [
            'geral' => $this->configuracaoModel->findPrimeira() ?: $this->configuracaoPadrao(),
            'regras' => $this->regrasAgenda(),
            'horarios' => $this->horariosComPadrao(),
            'feriados' => $this->feriadoModel->all(),
            'bloqueios' => $this->bloqueioModel->all(),
            'profissionais' => $this->profissionalModel->all(),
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

        if ($tipo === 'regras') {
            $config = $this->configuracaoModel->findPrimeira();
            if ($config) {
                $this->configuracaoModel->atualizarRegras((int)$config['id'], $this->sanitizarRegras($dados));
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
            $this->notificacaoModel->salvar($this->sanitizarNotificacoes($dados));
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

    public function criarBloqueio(array $dados): int
    {
        return $this->bloqueioModel->create($this->sanitizarBloqueio($dados));
    }

    public function atualizarBloqueio(int $id, array $dados): void
    {
        $this->bloqueioModel->update($id, $this->sanitizarBloqueio($dados));
    }

    public function removerBloqueio(int $id): void
    {
        $this->bloqueioModel->delete($id);
    }

    public function verificarFeriado(string $data): ?array
    {
        return $this->feriadoModel->findPorData($data);
    }

    public function verificarExpediente(string $data, string $horaInicio, int $duracao, ?int $profissionalId = null): array
    {
        $horario = $this->horarioPorData($data);
        $regras = $this->regrasAgenda();
        if (empty($horario['aberto'])) {
            return ['ok' => false, 'motivo' => 'O salao esta fechado neste dia.'];
        }

        if ($this->verificarFeriado($data)) {
            return ['ok' => false, 'motivo' => 'Nao e possivel agendar em feriado.'];
        }

        if (empty($regras['permitir_encaixe']) && !$this->horarioRespeitaIntervalo($data, $horaInicio)) {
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

        $bloqueio = $this->verificarBloqueio($data, $horaInicio, $this->calcularHoraFim($horaInicio, $duracao), $profissionalId);
        if ($bloqueio) {
            return ['ok' => false, 'motivo' => 'Horario bloqueado: ' . ($bloqueio['descricao'] ?? 'bloqueio da agenda') . '.'];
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
        $regras = $this->regrasAgenda();
        $intervalo = max(5, (int)($regras['intervalo_padrao'] ?? $horario['intervalo_agendamentos'] ?? 30));
        $inicio = DateTime::createFromFormat('H:i:s', $horario['hora_inicio']);
        $fimExpediente = DateTime::createFromFormat('H:i:s', $horario['hora_fim']);

        if (!$inicio || !$fimExpediente) {
            return [];
        }

        $agendamentos = $this->agendamentoModel->listarPorProfissional($profissionalId, $data);

        while ($inicio < $fimExpediente) {
            $hora = $inicio->format('H:i');
            $horaFim = $this->calcularHoraFim($hora, $duracao);
            $resultado = $this->verificarExpediente($data, $hora, $duracao, $profissionalId);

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
        $regras = $this->regrasAgenda();
        $intervalo = max(5, (int)($regras['intervalo_padrao'] ?? $horario['intervalo_agendamentos'] ?? 30));
        $base = strtotime($horario['hora_inicio'] ?? '');
        $hora = strtotime($horaInicio);

        if (!$base || !$hora || $hora < $base) {
            return false;
        }

        return ((int)(($hora - $base) / 60)) % $intervalo === 0;
    }

    public function conflitaComAgendamentos(string $horaInicio, string $horaFim, array $agendamentos, array $horario, ?int $ignoreAgendamentoId = null): bool
    {
        $regras = $this->regrasAgenda();
        if (!empty($regras['permitir_sobrepostos'])) {
            return false;
        }

        $limpeza = max(0, (int)($regras['tempo_limpeza'] ?? 0), (int)($horario['tempo_limpeza'] ?? 0), (int)($regras['tempo_minimo_atendimentos'] ?? 0));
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

    public function verificarBloqueio(string $data, string $horaInicio, string $horaFim, ?int $profissionalId = null): ?array
    {
        return $this->bloqueioModel->findConflito($data, $horaInicio, $horaFim, $profissionalId);
    }

    public function regrasAgenda(): array
    {
        $config = $this->configuracaoModel->findPrimeira() ?: $this->configuracaoPadrao();

        return [
            'tempo_minimo_atendimentos' => max(0, (int)($config['tempo_minimo_atendimentos'] ?? 0)),
            'tempo_limpeza' => max(0, (int)($config['tempo_limpeza'] ?? 0)),
            'antecedencia_minima_horas' => max(0, (int)($config['antecedencia_minima_horas'] ?? 0)),
            'antecedencia_maxima_dias' => max(1, (int)($config['antecedencia_maxima_dias'] ?? 90)),
            'permitir_encaixe' => !empty($config['permitir_encaixe']) ? 1 : 0,
            'permitir_sobrepostos' => !empty($config['permitir_sobrepostos']) ? 1 : 0,
            'intervalo_padrao' => max(5, (int)($config['intervalo_padrao'] ?? 30)),
            'duracao_padrao' => max(5, (int)($config['duracao_padrao'] ?? 60)),
        ];
    }

    public function resumoSistema(): array
    {
        $config = $this->configuracaoModel->findPrimeira() ?: $this->configuracaoPadrao();
        $horarios = $this->horariosComPadrao();
        $notificacoes = $this->notificacaoModel->findPrimeira() ?: $this->notificacaoPadrao();
        $diasAtivos = count(array_filter($horarios, static fn($horario) => !empty($horario['aberto'])));

        return [
            'expediente_configurado' => $diasAtivos . '/7 dias',
            'bloqueios_futuros' => $this->bloqueioModel->contarFuturos(),
            'logo_cadastrada' => !empty($config['logo']) || !empty($config['logo_horizontal']) || !empty($config['logo_quadrada']),
            'notificacoes_ativas' => !empty($notificacoes['email_ativo']) || !empty($notificacoes['whatsapp_ativo']) || !empty($notificacoes['lembrete_automatico']) || !empty($notificacoes['confirmacao_automatica']),
        ];
    }

    public function configuracaoPadrao(): array
    {
        return [
            'nome_salao' => "Ana's Beauty Shop",
            'telefone' => '',
            'whatsapp' => '',
            'email' => '',
            'site' => '',
            'endereco' => '',
            'cidade' => '',
            'estado' => '',
            'cep' => '',
            'cnpj' => '',
            'instagram' => '',
            'facebook' => '',
            'logo' => '',
            'favicon' => '',
            'logo_horizontal' => '',
            'logo_quadrada' => '',
            'cor_primaria' => '#EC4899',
            'cor_secundaria' => '#F5C2D3',
            'cor_destaque' => '#F59E0B',
            'intervalo_padrao' => 30,
            'duracao_padrao' => 60,
            'tempo_minimo_atendimentos' => 0,
            'tempo_limpeza' => 0,
            'antecedencia_minima_horas' => 0,
            'antecedencia_maxima_dias' => 90,
            'permitir_encaixe' => 0,
            'permitir_sobrepostos' => 0,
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
            'lembrete_automatico' => 0,
            'confirmacao_automatica' => 0,
            'mensagem_personalizada' => '',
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
        $site = trim($dados['site'] ?? '');
        if ($site !== '' && !filter_var($site, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Informe uma URL valida para o site.');
        }

        return [
            'nome_salao' => trim($dados['nome_salao'] ?? ''),
            'telefone' => trim($dados['telefone'] ?? ''),
            'whatsapp' => trim($dados['whatsapp'] ?? ''),
            'email' => filter_var(trim($dados['email'] ?? ''), FILTER_VALIDATE_EMAIL) ? trim($dados['email'] ?? '') : '',
            'site' => $site,
            'endereco' => trim($dados['endereco'] ?? ''),
            'cidade' => trim($dados['cidade'] ?? ''),
            'estado' => trim($dados['estado'] ?? ''),
            'cep' => trim($dados['cep'] ?? ''),
            'cnpj' => trim($dados['cnpj'] ?? ''),
            'instagram' => trim($dados['instagram'] ?? ''),
            'facebook' => trim($dados['facebook'] ?? ''),
            'cor_primaria' => $this->validarCor($dados['cor_primaria'] ?? '#EC4899', '#EC4899'),
            'cor_secundaria' => $this->validarCor($dados['cor_secundaria'] ?? '#F5C2D3', '#F5C2D3'),
            'cor_destaque' => $this->validarCor($dados['cor_destaque'] ?? '#F59E0B', '#F59E0B'),
        ];
    }

    private function sanitizarRegras(array $dados): array
    {
        return [
            'tempo_minimo_atendimentos' => $this->inteiroEntre($dados, 'tempo_minimo_atendimentos', 0, 240, 0, 'Tempo minimo entre atendimentos'),
            'tempo_limpeza' => $this->inteiroEntre($dados, 'tempo_limpeza', 0, 240, 0, 'Tempo de limpeza'),
            'antecedencia_minima_horas' => $this->inteiroEntre($dados, 'antecedencia_minima_horas', 0, 720, 0, 'Antecedencia minima'),
            'antecedencia_maxima_dias' => $this->inteiroEntre($dados, 'antecedencia_maxima_dias', 1, 365, 90, 'Antecedencia maxima'),
            'permitir_encaixe' => !empty($dados['permitir_encaixe']),
            'permitir_sobrepostos' => !empty($dados['permitir_sobrepostos']),
            'intervalo_padrao' => $this->inteiroEntre($dados, 'intervalo_padrao', 5, 240, 30, 'Intervalo padrao'),
            'duracao_padrao' => $this->inteiroEntre($dados, 'duracao_padrao', 5, 480, 60, 'Duracao padrao'),
        ];
    }

    private function sanitizarHorario(array $dados): array
    {
        $aberto = !empty($dados['aberto']);
        $horaInicio = $this->normalizarHora($dados['hora_inicio'] ?? null, 'Horario de inicio');
        $horaFim = $this->normalizarHora($dados['hora_fim'] ?? null, 'Horario de fim');
        $almocoInicio = $this->normalizarHora($dados['almoco_inicio'] ?? null, 'Inicio do almoco');
        $almocoFim = $this->normalizarHora($dados['almoco_fim'] ?? null, 'Fim do almoco');

        if ($aberto) {
            if ($horaInicio === null || $horaFim === null) {
                throw new RuntimeException('Informe inicio e fim do expediente para dias abertos.');
            }

            if (!$this->horaMenorQue($horaInicio, $horaFim)) {
                throw new RuntimeException('O horario de inicio deve ser menor que o horario de fim.');
            }
        }

        if (($almocoInicio === null) !== ($almocoFim === null)) {
            throw new RuntimeException('Informe inicio e fim do almoco, ou deixe ambos em branco.');
        }

        if ($almocoInicio !== null && !$this->horaMenorQue($almocoInicio, $almocoFim)) {
            throw new RuntimeException('O inicio do almoco deve ser menor que o fim do almoco.');
        }

        return [
            'aberto' => $aberto,
            'hora_inicio' => $horaInicio,
            'hora_fim' => $horaFim,
            'almoco_inicio' => $almocoInicio,
            'almoco_fim' => $almocoFim,
            'intervalo_agendamentos' => $this->inteiroEntre($dados, 'intervalo_agendamentos', 5, 240, 30, 'Intervalo de agendamentos'),
            'tempo_limpeza' => $this->inteiroEntre($dados, 'tempo_limpeza', 0, 240, 0, 'Tempo de limpeza'),
        ];
    }

    private function sanitizarFeriado(array $dados): array
    {
        $descricao = preg_replace('/\s+/', ' ', trim($dados['descricao'] ?? ''));
        if ($descricao === '') {
            throw new RuntimeException('A descricao do feriado e obrigatoria.');
        }

        return [
            'data' => $this->validarData($dados['data'] ?? '', 'Data do feriado'),
            'descricao' => $descricao,
            'recorrente' => !empty($dados['recorrente']),
        ];
    }

    private function sanitizarBloqueio(array $dados): array
    {
        $tipos = ['feriado', 'ferias', 'treinamento', 'manutencao', 'personalizado'];
        $tipo = $dados['tipo'] ?? 'personalizado';
        if (!in_array($tipo, $tipos, true)) {
            throw new RuntimeException('Tipo de bloqueio invalido.');
        }

        $descricao = preg_replace('/\s+/', ' ', trim($dados['descricao'] ?? ''));
        if ($descricao === '') {
            throw new RuntimeException('A descricao do bloqueio e obrigatoria.');
        }

        $horaInicio = $this->normalizarHora($dados['hora_inicio'] ?? null, 'Hora inicio do bloqueio');
        $horaFim = $this->normalizarHora($dados['hora_fim'] ?? null, 'Hora fim do bloqueio');
        if (($horaInicio === null) !== ($horaFim === null)) {
            throw new RuntimeException('Informe hora inicio e hora fim do bloqueio, ou deixe ambas em branco.');
        }

        if ($horaInicio !== null && !$this->horaMenorQue($horaInicio, $horaFim)) {
            throw new RuntimeException('A hora inicio do bloqueio deve ser menor que a hora fim.');
        }

        $profissionalId = !empty($dados['profissional_id']) ? (int)$dados['profissional_id'] : null;
        if ($profissionalId !== null) {
            $profissional = $this->profissionalModel->find($profissionalId);
            if (!$profissional || empty($profissional['ativo'])) {
                throw new RuntimeException('Profissional do bloqueio invalido ou inativo.');
            }
        }

        return [
            'tipo' => $tipo,
            'descricao' => $descricao,
            'data' => $this->validarData($dados['data'] ?? '', 'Data do bloqueio'),
            'hora_inicio' => $horaInicio,
            'hora_fim' => $horaFim,
            'profissional_id' => $profissionalId,
            'ativo' => !empty($dados['ativo']),
        ];
    }

    private function sanitizarNotificacoes(array $dados): array
    {
        return [
            'lembrar_cliente' => !empty($dados['lembrar_cliente']) ? 1 : 0,
            'horas_antes' => $this->inteiroEntre($dados, 'horas_antes', 1, 720, 24, 'Horas antes'),
            'lembrar_profissional' => !empty($dados['lembrar_profissional']) ? 1 : 0,
            'email_ativo' => !empty($dados['email_ativo']) ? 1 : 0,
            'whatsapp_ativo' => !empty($dados['whatsapp_ativo']) ? 1 : 0,
            'lembrete_automatico' => !empty($dados['lembrete_automatico']) ? 1 : 0,
            'confirmacao_automatica' => !empty($dados['confirmacao_automatica']) ? 1 : 0,
            'mensagem_personalizada' => trim($dados['mensagem_personalizada'] ?? ''),
        ];
    }

    private function validarCor(string $cor, string $padrao): string
    {
        $cor = trim($cor);
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $cor) ? strtoupper($cor) : $padrao;
    }

    private function normalizarHora(?string $hora, string $campo): ?string
    {
        $hora = trim((string)$hora);
        if ($hora === '') {
            return null;
        }

        $date = DateTime::createFromFormat('H:i', $hora);
        if (!$date || $date->format('H:i') !== $hora) {
            throw new RuntimeException($campo . ' deve estar no formato HH:MM.');
        }

        return $date->format('H:i:s');
    }

    private function validarData(string $data, string $campo): string
    {
        $data = trim($data);
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $data);
        if (!$date || $date->format('Y-m-d') !== $data) {
            throw new RuntimeException($campo . ' deve ser uma data valida no formato AAAA-MM-DD.');
        }

        return $data;
    }

    private function inteiroEntre(array $dados, string $campo, int $minimo, int $maximo, int $padrao, string $rotulo): int
    {
        $valor = $dados[$campo] ?? $padrao;
        if (is_string($valor)) {
            $valor = trim($valor);
        }

        if (!is_int($valor) && !preg_match('/^-?\d+$/', (string)$valor)) {
            throw new RuntimeException($rotulo . ' deve ser um numero inteiro.');
        }

        $valor = (int)$valor;
        if ($valor < $minimo || $valor > $maximo) {
            throw new RuntimeException($rotulo . ' deve estar entre ' . $minimo . ' e ' . $maximo . '.');
        }

        return $valor;
    }

    private function horaMenorQue(string $horaInicio, string $horaFim): bool
    {
        return strtotime($horaInicio) < strtotime($horaFim);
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
