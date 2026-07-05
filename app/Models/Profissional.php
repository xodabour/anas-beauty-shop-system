<?php
require_once __DIR__ . '/BaseModel.php';

class Profissional extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM profissionais WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM profissionais WHERE email = :email LIMIT 1', ['email' => $email]);
    }

    public function search(string $termo): array
    {
        if ($termo === '') {
            return $this->all();
        }

        return $this->fetchAll(
            'SELECT * FROM profissionais WHERE ativo = 1 AND (nome LIKE :search OR telefone LIKE :search OR email LIKE :search) ORDER BY nome ASC',
            ['search' => '%' . $termo . '%']
        );
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO profissionais (nome, telefone, email, cor_agenda, ativo) VALUES (:nome, :telefone, :email, :cor_agenda, :ativo)',
            [
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'email' => $dados['email'] ?? '',
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE profissionais SET nome = :nome, telefone = :telefone, email = :email, cor_agenda = :cor_agenda, ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
                'id' => $id,
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'email' => $dados['email'] ?? '',
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );
    }

    public function deactivate(int $id): void
    {
        $this->execute('UPDATE profissionais SET ativo = 0, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', ['id' => $id]);
    }
}
