<?php
require_once __DIR__ . '/BaseModel.php';

class Cliente extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM clientes WHERE ativo = 1 ORDER BY nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM clientes WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function search(string $termo): array
    {
        if ($termo === '') {
            return $this->all();
        }

        return $this->fetchAll(
            'SELECT * FROM clientes WHERE ativo = 1 AND (nome LIKE :search OR telefone LIKE :search OR whatsapp LIKE :search) ORDER BY nome ASC',
            ['search' => '%' . $termo . '%']
        );
    }

    public function searchPorProfissional(string $termo, int $profissionalId): array
    {
        $sql = 'SELECT DISTINCT c.* FROM clientes c INNER JOIN agendamentos a ON a.cliente_id = c.id WHERE c.ativo = 1 AND a.profissional_id = :profissional_id';
        $params = ['profissional_id' => $profissionalId];

        if ($termo !== '') {
            $sql .= ' AND (c.nome LIKE :search OR c.telefone LIKE :search OR c.whatsapp LIKE :search)';
            $params['search'] = '%' . $termo . '%';
        }

        $sql .= ' ORDER BY c.nome ASC';
        return $this->fetchAll($sql, $params);
    }

    public function pertenceAoProfissional(int $clienteId, int $profissionalId): bool
    {
        $resultado = $this->fetchOne(
            'SELECT 1 FROM agendamentos WHERE cliente_id = :cliente_id AND profissional_id = :profissional_id LIMIT 1',
            ['cliente_id' => $clienteId, 'profissional_id' => $profissionalId]
        );

        return $resultado !== null;
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO clientes (nome, telefone, whatsapp, instagram, aniversario, observacoes, ativo) VALUES (:nome, :telefone, :whatsapp, :instagram, :aniversario, :observacoes, :ativo)',
            [
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'aniversario' => $dados['aniversario'] ?? null,
                'observacoes' => $dados['observacoes'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE clientes SET nome = :nome, telefone = :telefone, whatsapp = :whatsapp, instagram = :instagram, aniversario = :aniversario, observacoes = :observacoes, ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
                'id' => $id,
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'aniversario' => $dados['aniversario'] ?? null,
                'observacoes' => $dados['observacoes'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );
    }

    public function deactivate(int $id): void
    {
        $this->execute('UPDATE clientes SET ativo = 0, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', ['id' => $id]);
    }

    public function getHistorico(int $clienteId): array
    {
        return $this->fetchAll(
            'SELECT a.id, a.data, a.hora_inicio, a.hora_fim, a.valor, a.observacoes, a.status_id, pr.nome AS procedimento_nome, pf.nome AS profissional_nome, sa.nome AS status_nome FROM agendamentos a LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN profissionais pf ON pf.id = a.profissional_id LEFT JOIN status_agendamento sa ON sa.id = a.status_id WHERE a.cliente_id = :cliente_id ORDER BY a.data DESC, a.hora_inicio DESC',
            ['cliente_id' => $clienteId]
        );
    }

    public function getResumo(int $clienteId): array
    {
        $historico = $this->getHistorico($clienteId);
        $totalAtendimentos = count($historico);
        $totalGasto = 0;
        $ultimoAtendimento = null;
        $proximoAgendamento = null;

        foreach ($historico as $item) {
            $totalGasto += (float)($item['valor'] ?? 0);
            if ($ultimoAtendimento === null) {
                $ultimoAtendimento = $item;
            }
        }

        foreach ($historico as $item) {
            if ((int)($item['status_id'] ?? 0) !== 5 && ($item['data'] ?? '') >= date('Y-m-d')) {
                $proximoAgendamento = $item;
                break;
            }
        }

        return [
            'total_atendimentos' => $totalAtendimentos,
            'total_gasto' => $totalGasto,
            'ultimo_atendimento' => $ultimoAtendimento,
            'proximo_agendamento' => $proximoAgendamento,
        ];
    }
}
