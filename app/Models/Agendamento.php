<?php
require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/AgendamentoItem.php';

class Agendamento extends BaseModel
{
    private ?AgendamentoItem $itemModel = null;

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM agendamentos WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function listarPorData(string $data): array
    {
        if (!$this->itensDisponiveis()) {
            return $this->fetchAll('SELECT * FROM agendamentos WHERE data = :data ORDER BY hora_inicio ASC', ['data' => $data]);
        }

        return $this->fetchAll(
            'SELECT ai.*, ai.id AS item_id, a.id, a.id AS agendamento_id, a.cliente_id, a.data, a.observacoes, a.valor_total, a.status_id AS agendamento_status_id
             FROM agendamentos_itens ai
             INNER JOIN agendamentos a ON a.id = ai.agendamento_id
             WHERE a.data = :data
             ORDER BY ai.hora_inicio ASC, ai.ordem ASC, ai.id ASC',
            ['data' => $data]
        );
    }

    public function listarPorDataComDetalhes(string $data): array
    {
        if (!$this->itensDisponiveis()) {
            return $this->fetchAll(
                'SELECT a.*, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.duracao_minutos, pr.cor_agenda, s.nome AS status_nome
                 FROM agendamentos a
                 LEFT JOIN clientes c ON c.id = a.cliente_id
                 LEFT JOIN profissionais p ON p.id = a.profissional_id
                 LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id
                 LEFT JOIN status_agendamento s ON s.id = a.status_id
                 WHERE a.data = :data
                 ORDER BY a.hora_inicio ASC',
                ['data' => $data]
            );
        }

        return $this->fetchAll(
            'SELECT a.*, a.id AS agendamento_id, ai.id AS item_id, ai.profissional_id, ai.procedimento_id,
                    ai.status_id, ai.hora_inicio, ai.hora_fim, ai.duracao_minutos, ai.valor, ai.ordem,
                    ai.observacoes AS item_observacoes, a.status_id AS agendamento_status_id,
                    c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome,
                    pr.cor_agenda, s.nome AS status_nome, sg.nome AS agendamento_status_nome,
                    COALESCE(a.valor_total, a.valor, 0) AS valor_total
             FROM agendamentos a
             INNER JOIN agendamentos_itens ai ON ai.agendamento_id = a.id
             LEFT JOIN clientes c ON c.id = a.cliente_id
             LEFT JOIN profissionais p ON p.id = ai.profissional_id
             LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id
             LEFT JOIN status_agendamento s ON s.id = ai.status_id
             LEFT JOIN status_agendamento sg ON sg.id = a.status_id
             WHERE a.data = :data
             ORDER BY ai.hora_inicio ASC, ai.ordem ASC, ai.id ASC',
            ['data' => $data]
        );
    }

    public function findComDetalhes(int $id): ?array
    {
        if (!$this->itensDisponiveis()) {
            return $this->fetchOne(
                'SELECT a.*, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.duracao_minutos, pr.cor_agenda, s.nome AS status_nome
                 FROM agendamentos a
                 LEFT JOIN clientes c ON c.id = a.cliente_id
                 LEFT JOIN profissionais p ON p.id = a.profissional_id
                 LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id
                 LEFT JOIN status_agendamento s ON s.id = a.status_id
                 WHERE a.id = :id LIMIT 1',
                ['id' => $id]
            );
        }

        $agendamento = $this->fetchOne(
            'SELECT a.*, c.nome AS cliente_nome, s.nome AS status_nome, COALESCE(a.valor_total, a.valor, 0) AS valor_total
             FROM agendamentos a
             LEFT JOIN clientes c ON c.id = a.cliente_id
             LEFT JOIN status_agendamento s ON s.id = a.status_id
             WHERE a.id = :id LIMIT 1',
            ['id' => $id]
        );

        if (!$agendamento) {
            return null;
        }

        $itens = $this->itemModel()->listarPorAgendamento($id);
        $agendamento['itens'] = $itens;
        if (!empty($itens)) {
            $primeiro = $itens[0];
            foreach (['profissional_id', 'procedimento_id', 'hora_inicio', 'hora_fim', 'duracao_minutos', 'valor', 'profissional_nome', 'procedimento_nome', 'cor_agenda'] as $campo) {
                $agendamento[$campo] = $primeiro[$campo] ?? ($agendamento[$campo] ?? null);
            }
        }

        return $agendamento;
    }

    public function listarPorProfissional(int $profissionalId, string $data): array
    {
        if (!$this->itensDisponiveis()) {
            return $this->fetchAll('SELECT * FROM agendamentos WHERE profissional_id = :profissional_id AND data = :data ORDER BY hora_inicio ASC', [
                'profissional_id' => $profissionalId,
                'data' => $data,
            ]);
        }

        return $this->itemModel()->listarPorProfissionalData($profissionalId, $data);
    }

    public function create(array $dados): int
    {
        $colunas = 'cliente_id, profissional_id, procedimento_id, status_id, data, hora_inicio, hora_fim, valor, observacoes';
        $valores = ':cliente_id, :profissional_id, :procedimento_id, :status_id, :data, :hora_inicio, :hora_fim, :valor, :observacoes';
        $params = [
            'cliente_id' => (int)($dados['cliente_id'] ?? 0),
            'profissional_id' => (int)($dados['profissional_id'] ?? 0),
            'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
            'status_id' => (int)($dados['status_id'] ?? $this->statusIdPadraoOuPrimeiro()),
            'data' => $dados['data'],
            'hora_inicio' => $dados['hora_inicio'],
            'hora_fim' => $dados['hora_fim'],
            'valor' => (float)($dados['valor'] ?? 0),
            'observacoes' => $dados['observacoes'] ?? '',
        ];

        if ($this->temColunaValorTotal()) {
            $colunas .= ', valor_total';
            $valores .= ', :valor_total';
            $params['valor_total'] = (float)($dados['valor_total'] ?? $dados['valor'] ?? 0);
        }

        $this->execute('INSERT INTO agendamentos (' . $colunas . ') VALUES (' . $valores . ')', $params);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $valorTotalSql = $this->temColunaValorTotal() ? ', valor_total = :valor_total' : '';
        $params = [
            'id' => $id,
            'cliente_id' => (int)($dados['cliente_id'] ?? 0),
            'profissional_id' => (int)($dados['profissional_id'] ?? 0),
            'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
            'status_id' => (int)($dados['status_id'] ?? $this->statusIdPadraoOuPrimeiro()),
            'data' => $dados['data'],
            'hora_inicio' => $dados['hora_inicio'],
            'hora_fim' => $dados['hora_fim'],
            'valor' => (float)($dados['valor'] ?? 0),
            'observacoes' => $dados['observacoes'] ?? '',
        ];

        if ($this->temColunaValorTotal()) {
            $params['valor_total'] = (float)($dados['valor_total'] ?? $dados['valor'] ?? 0);
        }

        $this->execute(
            'UPDATE agendamentos
             SET cliente_id = :cliente_id, profissional_id = :profissional_id, procedimento_id = :procedimento_id,
                 status_id = :status_id, data = :data, hora_inicio = :hora_inicio, hora_fim = :hora_fim,
                 valor = :valor, observacoes = :observacoes' . $valorTotalSql . ', atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id',
            $params
        );
    }

    public function atualizarValorTotal(int $id, float $valorTotal): void
    {
        if ($id <= 0 || !$this->temColunaValorTotal()) {
            return;
        }

        $this->execute(
            'UPDATE agendamentos SET valor_total = :valor_total, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            ['id' => $id, 'valor_total' => $valorTotal]
        );
    }

    public function statusIdPorNome(string $nome): ?int
    {
        $status = $this->fetchOne('SELECT id FROM status_agendamento WHERE nome = :nome LIMIT 1', ['nome' => $nome]);

        return $status ? (int)$status['id'] : null;
    }

    public function statusIdPorNomes(array $nomes): ?int
    {
        foreach ($nomes as $nome) {
            $statusId = $this->statusIdPorNome((string)$nome);
            if ($statusId !== null) {
                return $statusId;
            }
        }

        return null;
    }

    public function listarStatus(): array
    {
        return $this->fetchAll('SELECT id, nome FROM status_agendamento ORDER BY id ASC');
    }

    public function statusOptions(): array
    {
        $options = [];
        foreach ($this->listarStatus() as $status) {
            $options[(int)$status['id']] = (string)$status['nome'];
        }

        return $options;
    }

    public function statusIdPadrao(): ?int
    {
        return $this->statusIdPorNomes(['Agendado']);
    }

    public function primeiroStatusId(): ?int
    {
        $status = $this->fetchOne('SELECT id FROM status_agendamento ORDER BY id ASC LIMIT 1');

        return $status ? (int)$status['id'] : null;
    }

    public function statusIdPadraoOuPrimeiro(): int
    {
        $statusId = $this->statusIdPadrao() ?? $this->primeiroStatusId();
        if ($statusId === null) {
            throw new RuntimeException('Nenhum status de agendamento cadastrado.');
        }

        return $statusId;
    }

    public function statusIdsPorNomes(array $mapa): array
    {
        $ids = [];
        foreach ($mapa as $chave => $nomes) {
            $ids[$chave] = $this->statusIdPorNomes((array)$nomes);
        }

        return $ids;
    }

    public function cancel(int $id): void
    {
        $statusCancelado = $this->statusIdPorNomes(['Cancelado']);
        if ($statusCancelado === null) {
            throw new RuntimeException('Status Cancelado nao encontrado.');
        }

        $this->atualizarStatus($id, $statusCancelado);
        $this->itemModel()->atualizarStatusPorAgendamento($id, $statusCancelado);
    }

    public function concluir(int $id): void
    {
        $statusConcluido = $this->statusIdPorNomes(['Concluido', 'Concluído']);
        if ($statusConcluido === null) {
            throw new RuntimeException('Status Concluido nao encontrado.');
        }

        $this->atualizarStatus($id, $statusConcluido);
        $this->itemModel()->atualizarStatusPorAgendamento($id, $statusConcluido);
    }

    public function atualizarStatus(int $id, int $statusId): void
    {
        $this->execute('UPDATE agendamentos SET status_id = :status_id, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', [
            'id' => $id,
            'status_id' => $statusId,
        ]);
    }

    public function listarHoje(): array
    {
        return $this->fetchAll('SELECT * FROM agendamentos WHERE data = CURDATE() ORDER BY hora_inicio ASC');
    }

    public function listarSemana(): array
    {
        return $this->fetchAll('SELECT * FROM agendamentos WHERE data BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY) ORDER BY data ASC, hora_inicio ASC');
    }

    public function itensDisponiveis(): bool
    {
        return $this->itemModel()->tabelaExiste();
    }

    private function itemModel(): AgendamentoItem
    {
        if ($this->itemModel === null) {
            $this->itemModel = new AgendamentoItem($this->pdo);
        }

        return $this->itemModel;
    }

    private function temColunaValorTotal(): bool
    {
        static $temColuna = null;
        if ($temColuna !== null) {
            return $temColuna;
        }

        try {
            $coluna = $this->fetchOne(
                'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND COLUMN_NAME = :coluna LIMIT 1',
                ['tabela' => 'agendamentos', 'coluna' => 'valor_total']
            );
            $temColuna = $coluna !== null;
        } catch (Throwable $e) {
            $temColuna = false;
        }

        return $temColuna;
    }
}
