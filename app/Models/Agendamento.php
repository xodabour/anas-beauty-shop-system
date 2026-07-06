<?php
require_once __DIR__ . '/BaseModel.php';

class Agendamento extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM agendamentos WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function listarPorData(string $data): array
    {
        return $this->fetchAll('SELECT * FROM agendamentos WHERE data = :data ORDER BY hora_inicio ASC', ['data' => $data]);
    }

    public function listarPorDataComDetalhes(string $data): array
    {
        return $this->fetchAll(
            'SELECT a.*, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.duracao_minutos, pr.cor_agenda, s.nome AS status_nome FROM agendamentos a LEFT JOIN clientes c ON c.id = a.cliente_id LEFT JOIN profissionais p ON p.id = a.profissional_id LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN status_agendamento s ON s.id = a.status_id WHERE a.data = :data ORDER BY a.hora_inicio ASC',
            ['data' => $data]
        );
    }

    public function findComDetalhes(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT a.*, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.duracao_minutos, pr.cor_agenda, s.nome AS status_nome FROM agendamentos a LEFT JOIN clientes c ON c.id = a.cliente_id LEFT JOIN profissionais p ON p.id = a.profissional_id LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN status_agendamento s ON s.id = a.status_id WHERE a.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function listarPorProfissional(int $profissionalId, string $data): array
    {
        return $this->fetchAll('SELECT * FROM agendamentos WHERE profissional_id = :profissional_id AND data = :data ORDER BY hora_inicio ASC', [
            'profissional_id' => $profissionalId,
            'data' => $data,
        ]);
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO agendamentos (cliente_id, profissional_id, procedimento_id, status_id, data, hora_inicio, hora_fim, valor, observacoes) VALUES (:cliente_id, :profissional_id, :procedimento_id, :status_id, :data, :hora_inicio, :hora_fim, :valor, :observacoes)',
            [
                'cliente_id' => (int)($dados['cliente_id'] ?? 0),
                'profissional_id' => (int)($dados['profissional_id'] ?? 0),
                'procedimento_id' => (int)($dados['procedimento_id'] ?? 0),
                'status_id' => (int)($dados['status_id'] ?? $this->statusIdPadraoOuPrimeiro()),
                'data' => $dados['data'],
                'hora_inicio' => $dados['hora_inicio'],
                'hora_fim' => $dados['hora_fim'],
                'valor' => (float)($dados['valor'] ?? 0),
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE agendamentos SET cliente_id = :cliente_id, profissional_id = :profissional_id, procedimento_id = :procedimento_id, status_id = :status_id, data = :data, hora_inicio = :hora_inicio, hora_fim = :hora_fim, valor = :valor, observacoes = :observacoes, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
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
            ]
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

        $this->execute('UPDATE agendamentos SET status_id = :status_id, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', [
            'id' => $id,
            'status_id' => $statusCancelado,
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
}
