<?php
require_once __DIR__ . '/BaseModel.php';

class CategoriaProcedimento extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM categorias_procedimentos WHERE ativo = 1 ORDER BY ordem ASC, nome ASC');
    }

    public function allComInativas(): array
    {
        return $this->fetchAll('SELECT * FROM categorias_procedimentos ORDER BY ativo DESC, ordem ASC, nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM categorias_procedimentos WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO categorias_procedimentos (nome, ordem, ativo) VALUES (:nome, :ordem, :ativo)',
            [
                'nome' => $dados['nome'],
                'ordem' => $dados['ordem'] ?? 0,
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE categorias_procedimentos SET nome = :nome, ordem = :ordem, ativo = :ativo WHERE id = :id',
            [
                'id' => $id,
                'nome' => $dados['nome'],
                'ordem' => (int)($dados['ordem'] ?? 0),
                'ativo' => !empty($dados['ativo']) ? 1 : 0,
            ]
        );
    }

    public function setStatus(int $id, bool $ativo): void
    {
        $this->execute('UPDATE categorias_procedimentos SET ativo = :ativo WHERE id = :id', [
            'id' => $id,
            'ativo' => $ativo ? 1 : 0,
        ]);
    }

    public function possuiProcedimentosAtivos(int $id): bool
    {
        $resultado = $this->fetchOne(
            'SELECT 1 FROM procedimentos WHERE categoria_id = :id AND ativo = 1 LIMIT 1',
            ['id' => $id]
        );

        return $resultado !== null;
    }
}
