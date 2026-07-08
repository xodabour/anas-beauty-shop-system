<?php
require_once __DIR__ . '/BaseModel.php';

class Procedimento extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT p.*, c.nome AS categoria_nome FROM procedimentos p LEFT JOIN categorias_procedimentos c ON c.id = p.categoria_id WHERE p.ativo = 1 ORDER BY p.nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT p.*, c.nome AS categoria_nome FROM procedimentos p LEFT JOIN categorias_procedimentos c ON c.id = p.categoria_id WHERE p.id = :id LIMIT 1', ['id' => $id]);
    }

    public function search(string $termo): array
    {
        if ($termo === '') {
            return $this->all();
        }

        return $this->fetchAll(
            'SELECT p.*, c.nome AS categoria_nome FROM procedimentos p LEFT JOIN categorias_procedimentos c ON c.id = p.categoria_id WHERE p.ativo = 1 AND (p.nome LIKE :search OR p.descricao LIKE :search OR c.nome LIKE :search) ORDER BY p.nome ASC',
            ['search' => '%' . $termo . '%']
        );
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO procedimentos (categoria_id, nome, descricao, duracao_minutos, valor, cor_agenda, ativo) VALUES (:categoria_id, :nome, :descricao, :duracao_minutos, :valor, :cor_agenda, :ativo)',
            [
                'categoria_id' => (int)($dados['categoria_id'] ?? 0),
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'] ?? '',
                'duracao_minutos' => (int)($dados['duracao_minutos'] ?? 0),
                'valor' => (float)($dados['valor'] ?? 0),
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE procedimentos SET categoria_id = :categoria_id, nome = :nome, descricao = :descricao, duracao_minutos = :duracao_minutos, valor = :valor, cor_agenda = :cor_agenda, ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
                'id' => $id,
                'categoria_id' => (int)($dados['categoria_id'] ?? 0),
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'] ?? '',
                'duracao_minutos' => (int)($dados['duracao_minutos'] ?? 0),
                'valor' => (float)($dados['valor'] ?? 0),
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );
    }

    public function findDuplicadoPorNomeCategoria(int $categoriaId, string $nome, int $ignorarId = 0): ?array
    {
        $sql = 'SELECT id, nome FROM procedimentos WHERE categoria_id = :categoria_id AND LOWER(nome) = LOWER(:nome)';
        $params = [
            'categoria_id' => $categoriaId,
            'nome' => $nome,
        ];

        if ($ignorarId > 0) {
            $sql .= ' AND id <> :ignorar_id';
            $params['ignorar_id'] = $ignorarId;
        }

        $sql .= ' LIMIT 1';

        return $this->fetchOne($sql, $params);
    }

    public function setStatus(int $id, bool $ativo): void
    {
        $this->execute('UPDATE procedimentos SET ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', [
            'id' => $id,
            'ativo' => $ativo ? 1 : 0,
        ]);
    }

    public function possuiAgendamentosFuturos(int $id): bool
    {
        if ($this->temTabelaAgendamentosItens()) {
            $resultadoItens = $this->fetchOne(
                'SELECT 1 FROM agendamentos_itens ai INNER JOIN agendamentos a ON a.id = ai.agendamento_id WHERE ai.procedimento_id = :id AND (a.data > CURDATE() OR (a.data = CURDATE() AND ai.hora_inicio >= CURTIME())) LIMIT 1',
                ['id' => $id]
            );

            if ($resultadoItens !== null) {
                return true;
            }
        }

        $resultado = $this->fetchOne(
            'SELECT 1 FROM agendamentos WHERE procedimento_id = :id AND (data > CURDATE() OR (data = CURDATE() AND hora_inicio >= CURTIME())) LIMIT 1',
            ['id' => $id]
        );

        return $resultado !== null;
    }

    public function deactivate(int $id): void
    {
        $this->setStatus($id, false);
    }

    private function temTabelaAgendamentosItens(): bool
    {
        static $temTabela = null;

        if ($temTabela !== null) {
            return $temTabela;
        }

        $tabela = $this->fetchOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1',
            ['table' => 'agendamentos_itens']
        );

        $temTabela = $tabela !== null;
        return $temTabela;
    }
}
