<?php
require_once __DIR__ . '/BaseModel.php';

class CategoriaProcedimento extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM categorias_procedimentos ORDER BY ordem ASC, nome ASC');
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO categorias_procedimentos (nome, ordem) VALUES (:nome, :ordem)',
            [
                'nome' => $dados['nome'],
                'ordem' => $dados['ordem'] ?? 0,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }
}
