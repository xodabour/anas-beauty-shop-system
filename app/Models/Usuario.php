<?php
require_once __DIR__ . '/BaseModel.php';

class Usuario extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT u.id, u.nome, u.email, r.nome AS role_nome FROM usuarios u LEFT JOIN roles r ON r.id = u.role_id ORDER BY u.nome ASC');
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT u.id, u.nome, u.email, u.senha, u.role_id, r.nome AS role_nome FROM usuarios u LEFT JOIN roles r ON r.id = u.role_id WHERE u.email = :email LIMIT 1', ['email' => $email]);
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT u.id, u.nome, u.email, u.senha, u.role_id, r.nome AS role_nome FROM usuarios u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = :id LIMIT 1', ['id' => $id]);
    }

    public function updateProfile(int $id, array $dados): void
    {
        $campos = [];
        $params = ['id' => $id];

        foreach ($dados as $campo => $valor) {
            $campos[] = "$campo = :$campo";
            $params[$campo] = $valor;
        }

        if ($campos === []) {
            return;
        }

        $sql = 'UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = :id';
        $this->execute($sql, $params);
    }
}
