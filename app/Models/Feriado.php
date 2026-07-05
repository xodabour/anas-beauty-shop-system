<?php
require_once __DIR__ . '/BaseModel.php';

class Feriado extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM feriados ORDER BY data ASC, descricao ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM feriados WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $dados): int
    {
        $this->execute(
            'INSERT INTO feriados (data, descricao, recorrente) VALUES (:data, :descricao, :recorrente)',
            [
                'data' => $dados['data'],
                'descricao' => $dados['descricao'],
                'recorrente' => !empty($dados['recorrente']) ? 1 : 0,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE feriados SET data = :data, descricao = :descricao, recorrente = :recorrente WHERE id = :id',
            [
                'id' => $id,
                'data' => $dados['data'],
                'descricao' => $dados['descricao'],
                'recorrente' => !empty($dados['recorrente']) ? 1 : 0,
            ]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM feriados WHERE id = :id', ['id' => $id]);
    }

    public function findPorData(string $data): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM feriados WHERE data = :data OR (recorrente = 1 AND DATE_FORMAT(data, "%m-%d") = DATE_FORMAT(:data_recorrente, "%m-%d")) ORDER BY recorrente ASC LIMIT 1',
            ['data' => $data, 'data_recorrente' => $data]
        );
    }
}
