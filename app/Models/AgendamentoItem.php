<?php
require_once __DIR__ . '/BaseModel.php';

class AgendamentoItem extends BaseModel
{
    public function listarPorAgendamento(int $agendamentoId): array
    {
        if ($agendamentoId <= 0 || !$this->tabelaExiste()) {
            return [];
        }

        return $this->fetchAll(
            'SELECT ai.*, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.duracao_minutos AS procedimento_duracao, pr.cor_agenda, s.nome AS status_nome
             FROM agendamentos_itens ai
             LEFT JOIN profissionais p ON p.id = ai.profissional_id
             LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id
             LEFT JOIN status_agendamento s ON s.id = ai.status_id
             WHERE ai.agendamento_id = :agendamento_id
             ORDER BY ai.ordem ASC, ai.hora_inicio ASC, ai.id ASC',
            ['agendamento_id' => $agendamentoId]
        );
    }

    public function listarPorData(string $data): array
    {
        if (!$this->tabelaExiste()) {
            return [];
        }

        return $this->fetchAll(
            'SELECT ai.*, a.cliente_id, a.data, a.observacoes AS agendamento_observacoes, a.valor_total, a.status_id AS agendamento_status_id,
                    c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.cor_agenda, s.nome AS status_nome
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             LEFT JOIN clientes c ON c.id = a.cliente_id
             LEFT JOIN profissionais p ON p.id = ai.profissional_id
             LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id
             LEFT JOIN status_agendamento s ON s.id = ai.status_id
             WHERE a.data = :data
             ORDER BY ai.hora_inicio ASC, ai.ordem ASC, ai.id ASC',
            ['data' => $data]
        );
    }

    public function listarPorProfissionalData(int $profissionalId, string $data): array
    {
        if ($profissionalId <= 0 || !$this->tabelaExiste()) {
            return [];
        }

        return $this->fetchAll(
            'SELECT ai.*, a.data
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             WHERE ai.profissional_id = :profissional_id AND a.data = :data
             ORDER BY ai.hora_inicio ASC, ai.ordem ASC',
            ['profissional_id' => $profissionalId, 'data' => $data]
        );
    }

    public function criar(array $dados): int
    {
        $this->execute(
            'INSERT INTO agendamentos_itens (agendamento_id, profissional_id, procedimento_id, status_id, hora_inicio, hora_fim, duracao_minutos, valor, ordem, observacoes)
             VALUES (:agendamento_id, :profissional_id, :procedimento_id, :status_id, :hora_inicio, :hora_fim, :duracao_minutos, :valor, :ordem, :observacoes)',
            [
                'agendamento_id' => (int)($dados['agendamento_id'] ?? 0),
                'profissional_id' => (int)($dados['profissional_id'] ?? 0),
                'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
                'status_id' => (int)($dados['status_id'] ?? 0),
                'hora_inicio' => $dados['hora_inicio'] ?? '',
                'hora_fim' => $dados['hora_fim'] ?? '',
                'duracao_minutos' => (int)($dados['duracao_minutos'] ?? 0),
                'valor' => (float)($dados['valor'] ?? 0),
                'ordem' => (int)($dados['ordem'] ?? 1),
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function atualizar(int $id, array $dados): bool
    {
        if ($id <= 0) {
            return false;
        }

        $stmt = $this->execute(
            'UPDATE agendamentos_itens
             SET profissional_id = :profissional_id, procedimento_id = :procedimento_id, status_id = :status_id,
                 hora_inicio = :hora_inicio, hora_fim = :hora_fim, duracao_minutos = :duracao_minutos,
                 valor = :valor, ordem = :ordem, observacoes = :observacoes, atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id',
            [
                'id' => $id,
                'profissional_id' => (int)($dados['profissional_id'] ?? 0),
                'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
                'status_id' => (int)($dados['status_id'] ?? 0),
                'hora_inicio' => $dados['hora_inicio'] ?? '',
                'hora_fim' => $dados['hora_fim'] ?? '',
                'duracao_minutos' => (int)($dados['duracao_minutos'] ?? 0),
                'valor' => (float)($dados['valor'] ?? 0),
                'ordem' => (int)($dados['ordem'] ?? 1),
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function excluirPorAgendamento(int $agendamentoId): bool
    {
        if ($agendamentoId <= 0 || !$this->tabelaExiste()) {
            return false;
        }

        $stmt = $this->execute('DELETE FROM agendamentos_itens WHERE agendamento_id = :agendamento_id', [
            'agendamento_id' => $agendamentoId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function totalPorAgendamento(int $agendamentoId): float
    {
        if ($agendamentoId <= 0 || !$this->tabelaExiste()) {
            return 0.0;
        }

        $resultado = $this->fetchOne(
            'SELECT COALESCE(SUM(valor), 0) AS total FROM agendamentos_itens WHERE agendamento_id = :agendamento_id',
            ['agendamento_id' => $agendamentoId]
        );

        return (float)($resultado['total'] ?? 0);
    }

    public function existeConflitoHorario(int $profissionalId, string $data, string $horaInicio, string $horaFim, ?int $ignorarItemId = null): bool
    {
        if ($profissionalId <= 0 || !$this->tabelaExiste()) {
            return false;
        }

        $params = [
            'profissional_id' => $profissionalId,
            'data' => $data,
            'hora_inicio' => $horaInicio,
            'hora_fim' => $horaFim,
        ];
        $ignoreSql = '';
        if ($ignorarItemId !== null) {
            $ignoreSql = ' AND ai.id <> :ignorar_item_id';
            $params['ignorar_item_id'] = $ignorarItemId;
        }

        $resultado = $this->fetchOne(
            'SELECT 1
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             WHERE ai.profissional_id = :profissional_id
               AND a.data = :data
               AND ai.hora_inicio < :hora_fim
               AND ai.hora_fim > :hora_inicio' . $ignoreSql . '
             LIMIT 1',
            $params
        );

        return $resultado !== null;
    }

    public function statusFinanceiroPorAgendamentos(array $agendamentoIds): array
    {
        $agendamentoIds = array_values(array_unique(array_filter(array_map('intval', $agendamentoIds), static fn($id) => $id > 0)));
        if (empty($agendamentoIds) || !$this->tabelaExiste()) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($agendamentoIds as $index => $agendamentoId) {
            $param = 'id' . $index;
            $placeholders[] = ':' . $param;
            $params[$param] = $agendamentoId;
        }

        $linhas = $this->fetchAll(
            'SELECT agendamento_id, COALESCE(SUM(valor), 0) AS total
             FROM agendamentos_itens
             WHERE agendamento_id IN (' . implode(',', $placeholders) . ')
             GROUP BY agendamento_id',
            $params
        );

        $totais = [];
        foreach ($linhas as $linha) {
            $totais[(int)$linha['agendamento_id']] = (float)$linha['total'];
        }

        return $totais;
    }

    public function temItensFuturosPorProfissional(int $profissionalId): bool
    {
        if ($profissionalId <= 0 || !$this->tabelaExiste()) {
            return false;
        }

        return $this->fetchOne(
            'SELECT 1
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             WHERE ai.profissional_id = :profissional_id
               AND (a.data > CURDATE() OR (a.data = CURDATE() AND ai.hora_inicio >= CURTIME()))
             LIMIT 1',
            ['profissional_id' => $profissionalId]
        ) !== null;
    }

    public function temItensFuturosPorProcedimento(int $procedimentoId): bool
    {
        if ($procedimentoId <= 0 || !$this->tabelaExiste()) {
            return false;
        }

        return $this->fetchOne(
            'SELECT 1
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             WHERE ai.procedimento_id = :procedimento_id
               AND (a.data > CURDATE() OR (a.data = CURDATE() AND ai.hora_inicio >= CURTIME()))
             LIMIT 1',
            ['procedimento_id' => $procedimentoId]
        ) !== null;
    }

    public function atualizarStatusPorAgendamento(int $agendamentoId, int $statusId): void
    {
        if ($agendamentoId <= 0 || $statusId <= 0 || !$this->tabelaExiste()) {
            return;
        }

        $this->execute(
            'UPDATE agendamentos_itens SET status_id = :status_id, atualizado_em = CURRENT_TIMESTAMP WHERE agendamento_id = :agendamento_id',
            ['agendamento_id' => $agendamentoId, 'status_id' => $statusId]
        );
    }

    public function tabelaExiste(): bool
    {
        static $existe = null;
        if ($existe !== null) {
            return $existe;
        }

        try {
            $resultado = $this->fetchOne(
                'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela LIMIT 1',
                ['tabela' => 'agendamentos_itens']
            );
            $existe = $resultado !== null;
        } catch (Throwable $e) {
            $existe = false;
        }

        return $existe;
    }
}
