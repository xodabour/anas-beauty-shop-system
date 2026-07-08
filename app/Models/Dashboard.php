<?php
require_once __DIR__ . '/BaseModel.php';

class Dashboard extends BaseModel
{
    public function getKpisHoje(): array
    {
        $capacidadeDia = $this->calcularCapacidadeDia(date('Y-m-d'));
        $status = $this->statusDashboard();
        $naoCancelado = $this->condicaoStatusDiferente($status['cancelado']);
        $paramsNaoCancelado = $this->paramsStatus('status_id', $status['cancelado']);
        $usaItens = $this->tabelaAgendamentosItensDisponivel();

        $agendados = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data = CURDATE()' . $naoCancelado, $paramsNaoCancelado)["total"];
        $servicosCanceladoSql = $status['cancelado'] === null ? '' : ' AND ai.status_id <> :item_status_id';
        $servicosParams = $status['cancelado'] === null ? [] : ['item_status_id' => $status['cancelado']];
        $servicos = $usaItens ? (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos_itens ai INNER JOIN agendamentos a ON a.id = ai.agendamento_id WHERE a.data = CURDATE()' . $servicosCanceladoSql, $servicosParams)["total"] : $agendados;
        $concluidos = $this->contarHojePorStatus($status['concluido']);
        $cancelados = $this->contarHojePorStatus($status['cancelado']);
        $previsto = (float)$this->fetchOne('SELECT COALESCE(SUM(' . $this->valorAgendamentoSql() . '),0) AS total FROM agendamentos WHERE data = CURDATE()' . $naoCancelado, $paramsNaoCancelado)["total"];
        $realizado = $this->somarHojePorStatus($status['concluido']);
        $recebido = $this->somarRecebidoHoje();
        $pendente = $this->somarPendenteHoje();
        $livres = max(0, $capacidadeDia - $servicos);
        $ocupacao = $capacidadeDia > 0 ? round(($servicos / $capacidadeDia) * 100, 1) : 0;

        return [
            'agendados' => $agendados,
            'servicos' => $servicos,
            'concluidos' => $concluidos,
            'cancelados' => $cancelados,
            'faturamento_previsto' => $previsto,
            'faturamento_realizado' => $realizado,
            'valor_recebido' => $recebido,
            'valor_pendente' => $pendente,
            'horarios_livres' => $livres,
            'taxa_ocupacao' => $ocupacao,
        ];
    }

    private function statusDashboard(): array
    {
        return [
            'concluido' => $this->statusIdPorNome('Concluido'),
            'cancelado' => $this->statusIdPorNome('Cancelado'),
            'faltou' => $this->statusIdPorNome('Faltou'),
        ];
    }

    private function statusIdPorNome(string $nome): ?int
    {
        $status = $this->fetchOne('SELECT id FROM status_agendamento WHERE nome = :nome LIMIT 1', ['nome' => $nome]);
        return $status ? (int)$status['id'] : null;
    }

    private function contarHojePorStatus(?int $statusId): int
    {
        if ($statusId === null) {
            return 0;
        }

        $resultado = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM agendamentos WHERE data = CURDATE() AND status_id = :status_id',
            ['status_id' => $statusId]
        );

        return (int)($resultado['total'] ?? 0);
    }

    private function somarHojePorStatus(?int $statusId): float
    {
        if ($statusId === null) {
            return 0.0;
        }

        $resultado = $this->fetchOne(
            'SELECT COALESCE(SUM(' . $this->valorAgendamentoSql() . '),0) AS total FROM agendamentos WHERE data = CURDATE() AND status_id = :status_id',
            ['status_id' => $statusId]
        );

        return (float)($resultado['total'] ?? 0);
    }

    private function somarRecebidoHoje(): float
    {
        if (!$this->tabelaPagamentosDisponivel()) {
            return 0.0;
        }

        try {
            $resultado = $this->fetchOne(
                'SELECT COALESCE(SUM(p.valor), 0) AS total FROM pagamentos p INNER JOIN agendamentos a ON a.id = p.agendamento_id WHERE a.data = CURDATE() AND p.status = :status',
                ['status' => 'recebido']
            );
        } catch (Throwable $e) {
            return 0.0;
        }

        return (float)($resultado['total'] ?? 0);
    }

    private function somarPendenteHoje(): float
    {
        if (!$this->tabelaPagamentosDisponivel()) {
            return 0.0;
        }

        try {
            $resultado = $this->fetchOne(
                'SELECT COALESCE(SUM(GREATEST(' . $this->valorAgendamentoAliasSql('a') . ' - COALESCE(p.total_recebido, 0), 0)), 0) AS total FROM agendamentos a LEFT JOIN (SELECT agendamento_id, SUM(valor) AS total_recebido FROM pagamentos WHERE status = :status GROUP BY agendamento_id) p ON p.agendamento_id = a.id WHERE a.data = CURDATE()',
                ['status' => 'recebido']
            );
        } catch (Throwable $e) {
            return 0.0;
        }

        return (float)($resultado['total'] ?? 0);
    }

    private function tabelaPagamentosDisponivel(): bool
    {
        try {
            $resultado = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name',
                ['table_name' => 'pagamentos']
            );
        } catch (Throwable $e) {
            return false;
        }

        return (int)($resultado['total'] ?? 0) > 0;
    }

    private function tabelaAgendamentosItensDisponivel(): bool
    {
        static $disponivel = null;
        if ($disponivel !== null) {
            return $disponivel;
        }

        try {
            $resultado = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name',
                ['table_name' => 'agendamentos_itens']
            );
        } catch (Throwable $e) {
            $disponivel = false;
            return false;
        }

        $disponivel = (int)($resultado['total'] ?? 0) > 0;
        return $disponivel;
    }

    private function colunaValorTotalDisponivel(): bool
    {
        static $disponivel = null;
        if ($disponivel !== null) {
            return $disponivel;
        }

        try {
            $resultado = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name',
                ['table_name' => 'agendamentos', 'column_name' => 'valor_total']
            );
        } catch (Throwable $e) {
            $disponivel = false;
            return false;
        }

        $disponivel = (int)($resultado['total'] ?? 0) > 0;
        return $disponivel;
    }

    private function valorAgendamentoSql(): string
    {
        return $this->colunaValorTotalDisponivel() ? 'COALESCE(valor_total, valor, 0)' : 'valor';
    }

    private function valorAgendamentoAliasSql(string $alias): string
    {
        return $this->colunaValorTotalDisponivel() ? 'COALESCE(' . $alias . '.valor_total, ' . $alias . '.valor, 0)' : $alias . '.valor';
    }

    private function condicaoStatusDiferente(?int $statusId, string $param = 'status_id'): string
    {
        return $statusId === null ? '' : ' AND status_id <> :' . $param;
    }

    private function paramsStatus(string $param, ?int $statusId): array
    {
        return $statusId === null ? [] : [$param => $statusId];
    }

    private function calcularCapacidadeDia(string $data): int
    {
        $horario = $this->horarioPorData($data);
        if (empty($horario['aberto']) || empty($horario['hora_inicio']) || empty($horario['hora_fim']) || $this->temFeriado($data)) {
            return 0;
        }

        $profissionais = $this->profissionaisAtivos();
        if (empty($profissionais)) {
            return 0;
        }

        $intervalo = $this->intervaloAgenda($horario);
        $duracao = $this->duracaoPadrao($intervalo);
        $inicio = DateTime::createFromFormat('H:i:s', $horario['hora_inicio']);
        $fimExpediente = DateTime::createFromFormat('H:i:s', $horario['hora_fim']);

        if (!$inicio || !$fimExpediente) {
            return 0;
        }

        $capacidade = 0;
        $bloqueios = $this->bloqueiosPorData($data);

        while ($inicio < $fimExpediente) {
            $horaInicio = $inicio->format('H:i:s');
            $horaFim = (clone $inicio)->modify('+' . $duracao . ' minutes');

            if ($horaFim <= $fimExpediente && !$this->conflitaComAlmoco($horario, $horaInicio, $horaFim->format('H:i:s'))) {
                foreach ($profissionais as $profissionalId) {
                    if (!$this->conflitaComBloqueio($bloqueios, $horaInicio, $horaFim->format('H:i:s'), $profissionalId)) {
                        $capacidade++;
                    }
                }
            }

            $inicio = $inicio->modify('+' . $intervalo . ' minutes');
        }

        return $capacidade;
    }

    private function horarioPorData(string $data): array
    {
        $date = DateTime::createFromFormat('Y-m-d', $data);
        $diaSemana = $date ? (int)$date->format('w') : 0;
        $horario = $this->fetchOne('SELECT * FROM configuracoes_horarios WHERE dia_semana = :dia_semana LIMIT 1', [
            'dia_semana' => $diaSemana,
        ]);

        return $horario ?: $this->horarioPadrao($diaSemana);
    }

    private function horarioPadrao(int $diaSemana): array
    {
        if ($diaSemana === 0) {
            return [
                'aberto' => 0,
                'hora_inicio' => null,
                'hora_fim' => null,
                'almoco_inicio' => null,
                'almoco_fim' => null,
                'intervalo_agendamentos' => 30,
            ];
        }

        return [
            'aberto' => 1,
            'hora_inicio' => '08:00:00',
            'hora_fim' => $diaSemana === 6 ? '12:00:00' : '18:00:00',
            'almoco_inicio' => $diaSemana === 6 ? null : '12:00:00',
            'almoco_fim' => $diaSemana === 6 ? null : '13:00:00',
            'intervalo_agendamentos' => 30,
        ];
    }

    private function temFeriado(string $data): bool
    {
        return (bool)$this->fetchOne(
            'SELECT id FROM feriados WHERE data = :data OR (recorrente = 1 AND DATE_FORMAT(data, "%m-%d") = DATE_FORMAT(:data_recorrente, "%m-%d")) LIMIT 1',
            ['data' => $data, 'data_recorrente' => $data]
        );
    }

    private function profissionaisAtivos(): array
    {
        $profissionais = $this->fetchAll('SELECT id FROM profissionais WHERE ativo = 1 ORDER BY id ASC');
        return array_map(static fn($profissional) => (int)$profissional['id'], $profissionais);
    }

    private function intervaloAgenda(array $horario): int
    {
        $config = $this->fetchOne('SELECT intervalo_padrao FROM configuracoes ORDER BY id ASC LIMIT 1') ?: [];
        return max(5, (int)($config['intervalo_padrao'] ?? $horario['intervalo_agendamentos'] ?? 30));
    }

    private function duracaoPadrao(int $intervalo): int
    {
        $config = $this->fetchOne('SELECT duracao_padrao FROM configuracoes ORDER BY id ASC LIMIT 1') ?: [];
        return max(5, (int)($config['duracao_padrao'] ?? $intervalo));
    }

    private function bloqueiosPorData(string $data): array
    {
        return $this->fetchAll(
            'SELECT profissional_id, hora_inicio, hora_fim FROM agenda_bloqueios WHERE ativo = 1 AND data = :data',
            ['data' => $data]
        );
    }

    private function conflitaComAlmoco(array $horario, string $horaInicio, string $horaFim): bool
    {
        if (empty($horario['almoco_inicio']) || empty($horario['almoco_fim'])) {
            return false;
        }

        return $this->periodosConflitam($horaInicio, $horaFim, $horario['almoco_inicio'], $horario['almoco_fim']);
    }

    private function conflitaComBloqueio(array $bloqueios, string $horaInicio, string $horaFim, int $profissionalId): bool
    {
        foreach ($bloqueios as $bloqueio) {
            if (!empty($bloqueio['profissional_id']) && (int)$bloqueio['profissional_id'] !== $profissionalId) {
                continue;
            }

            if (empty($bloqueio['hora_inicio']) || empty($bloqueio['hora_fim'])) {
                return true;
            }

            if ($this->periodosConflitam($horaInicio, $horaFim, $bloqueio['hora_inicio'], $bloqueio['hora_fim'])) {
                return true;
            }
        }

        return false;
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

    public function getKpisSemana(): array
    {
        $status = $this->statusDashboard();
        $naoCancelado = $this->condicaoStatusDiferente($status['cancelado']);
        $paramsNaoCancelado = $this->paramsStatus('status_id', $status['cancelado']);

        $totalAtendimentos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()')["total"];
        $faturamento = (float)$this->fetchOne('SELECT COALESCE(SUM(' . $this->valorAgendamentoSql() . '),0) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()' . $naoCancelado, $paramsNaoCancelado)["total"];
        $novosClientes = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM clientes WHERE criado_em BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()')["total"];
        if ($this->tabelaAgendamentosItensDisponivel()) {
            $procedimentoMaisRealizado = $this->fetchOne('SELECT pr.nome AS nome, COUNT(*) AS total FROM agendamentos_itens ai INNER JOIN agendamentos a ON a.id = ai.agendamento_id LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY ai.procedimento_id ORDER BY total DESC, pr.nome ASC LIMIT 1');
            $profissionalMaisAtendimentos = $this->fetchOne('SELECT pf.nome AS nome, COUNT(*) AS total FROM agendamentos_itens ai INNER JOIN agendamentos a ON a.id = ai.agendamento_id LEFT JOIN profissionais pf ON pf.id = ai.profissional_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY ai.profissional_id ORDER BY total DESC, pf.nome ASC LIMIT 1');
        } else {
            $procedimentoMaisRealizado = $this->fetchOne('SELECT pr.nome AS nome, COUNT(*) AS total FROM agendamentos a LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY a.procedimento_id ORDER BY total DESC, pr.nome ASC LIMIT 1');
            $profissionalMaisAtendimentos = $this->fetchOne('SELECT pf.nome AS nome, COUNT(*) AS total FROM agendamentos a LEFT JOIN profissionais pf ON pf.id = a.profissional_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY a.profissional_id ORDER BY total DESC, pf.nome ASC LIMIT 1');
        }

        return [
            'total_atendimentos' => $totalAtendimentos,
            'faturamento' => $faturamento,
            'novos_clientes' => $novosClientes,
            'procedimento_mais_realizado' => $procedimentoMaisRealizado ?: ['nome' => 'Nenhum', 'total' => 0],
            'profissional_com_mais_atendimentos' => $profissionalMaisAtendimentos ?: ['nome' => 'Nenhum', 'total' => 0],
        ];
    }

    public function getKpisMes(): array
    {
        $status = $this->statusDashboard();
        $naoCancelado = $this->condicaoStatusDiferente($status['cancelado']);
        $paramsNaoCancelado = $this->paramsStatus('status_id', $status['cancelado']);

        $totalClientesAtendidos = (int)$this->fetchOne('SELECT COUNT(DISTINCT cliente_id) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND cliente_id > 0')["total"];
        $totalFaturado = (float)$this->fetchOne('SELECT COALESCE(SUM(' . $this->valorAgendamentoSql() . '),0) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE()' . $naoCancelado, $paramsNaoCancelado)["total"];
        $totalAtendimentos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE()' . $naoCancelado, $paramsNaoCancelado)["total"];
        $ticketMedio = $totalAtendimentos > 0 ? round($totalFaturado / $totalAtendimentos, 2) : 0;
        $cancelamentos = $this->contarPeriodoPorStatus($status['cancelado'], 29);
        $faltas = $this->contarPeriodoPorStatus($status['faltou'], 29);
        $taxaCancelamento = $totalAtendimentos > 0 ? round(($cancelamentos / $totalAtendimentos) * 100, 1) : 0;
        $taxaFalta = $totalAtendimentos > 0 ? round(($faltas / $totalAtendimentos) * 100, 1) : 0;

        return [
            'total_clientes_atendidos' => $totalClientesAtendidos,
            'total_faturado' => $totalFaturado,
            'ticket_medio' => $ticketMedio,
            'taxa_cancelamento' => $taxaCancelamento,
            'taxa_falta' => $taxaFalta,
        ];
    }

    public function getProximosAtendimentos(): array
    {
        $status = $this->statusDashboard();
        $naoCancelado = $status['cancelado'] === null ? '' : ' AND a.status_id <> :cancelado_id';
        $params = $status['cancelado'] === null ? [] : ['cancelado_id' => $status['cancelado']];

        if ($this->tabelaAgendamentosItensDisponivel()) {
            $naoCanceladoItem = $status['cancelado'] === null ? '' : ' AND ai.status_id <> :cancelado_id';
            return $this->fetchAll(
                'SELECT a.id, ai.hora_inicio, ai.hora_fim, a.data, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.cor_agenda, ai.valor, ai.status_id, sa.nome AS status_nome
                 FROM agendamentos_itens ai
                 INNER JOIN agendamentos a ON a.id = ai.agendamento_id
                 LEFT JOIN clientes c ON c.id = a.cliente_id
                 LEFT JOIN profissionais p ON p.id = ai.profissional_id
                 LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id
                 LEFT JOIN status_agendamento sa ON sa.id = ai.status_id
                 WHERE a.data = CURDATE()' . $naoCanceladoItem . '
                 ORDER BY ai.hora_inicio ASC LIMIT 6',
                $params
            );
        }

        return $this->fetchAll(
            'SELECT a.id, a.hora_inicio, a.hora_fim, a.data, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.cor_agenda, a.valor, a.status_id, sa.nome AS status_nome FROM agendamentos a LEFT JOIN clientes c ON c.id = a.cliente_id LEFT JOIN profissionais p ON p.id = a.profissional_id LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN status_agendamento sa ON sa.id = a.status_id WHERE a.data = CURDATE()' . $naoCancelado . ' ORDER BY a.hora_inicio ASC LIMIT 6',
            $params
        );
    }

    private function contarPeriodoPorStatus(?int $statusId, int $dias): int
    {
        if ($statusId === null) {
            return 0;
        }

        $resultado = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL ' . (int)$dias . ' DAY) AND CURDATE() AND status_id = :status_id',
            ['status_id' => $statusId]
        );

        return (int)($resultado['total'] ?? 0);
    }

    public function getAlertas(): array
    {
        $aniversariantes = $this->fetchAll('SELECT id, nome, aniversario FROM clientes WHERE ativo = 1 AND MONTH(aniversario) = MONTH(CURDATE()) AND DAY(aniversario) = DAY(CURDATE())');
        $semRetorno = $this->fetchAll('SELECT c.id, c.nome, MAX(a.data) AS ultima_data FROM clientes c LEFT JOIN agendamentos a ON a.cliente_id = c.id GROUP BY c.id HAVING MAX(a.data) IS NOT NULL AND MAX(a.data) < DATE_SUB(CURDATE(), INTERVAL 90 DAY) ORDER BY ultima_data ASC LIMIT 5');
        $procedimentosInativos = $this->fetchAll('SELECT id, nome FROM procedimentos WHERE ativo = 0 ORDER BY nome ASC LIMIT 5');
        $profissionaisInativos = $this->fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 0 ORDER BY nome ASC LIMIT 5');

        return [
            'aniversariantes' => $aniversariantes,
            'sem_retorno' => $semRetorno,
            'procedimentos_inativos' => $procedimentosInativos,
            'profissionais_inativos' => $profissionaisInativos,
        ];
    }
}
