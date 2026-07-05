<?php
require_once __DIR__ . '/BaseModel.php';

class Role extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT id, nome, descricao, criado_em FROM roles ORDER BY id ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT id, nome, descricao, criado_em FROM roles WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByName(string $nome): ?array
    {
        return $this->fetchOne('SELECT id, nome, descricao, criado_em FROM roles WHERE nome = :nome LIMIT 1', ['nome' => $nome]);
    }
}
