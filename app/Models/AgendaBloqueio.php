<?php
require_once __DIR__ . '/BaseModel.php';

class AgendaBloqueio extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll(
            'SELECT b.*, p.nome AS profissional_nome FROM agenda_bloqueios b LEFT JOIN profissionais p ON p.id = b.profissional_id ORDER BY b.data ASC, b.hora_inicio ASC, b.descricao ASC'
        );
    }

    public function futuros(): array
    {
        return $this->fetchAll(
            'SELECT b.*, p.nome AS profissional_nome FROM agenda_bloqueios b LEFT JOIN profissionais p ON p.id = b.profissional_id WHERE b.ativo = 1 AND b.data >= CURDATE() ORDER BY b.data ASC, b.hora_inicio ASC LIMIT 10'
        );
    }

    public function contarFuturos(): int
    {
        $resultado = $this->fetchOne('SELECT COUNT(*) AS total FROM agenda_bloqueios WHERE ativo = 1 AND data >= CURDATE()');
        return (int)($resultado['total'] ?? 0);
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM agenda_bloqueios WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function create(array $dados): int
    {
        $this->execute(
            'INSERT INTO agenda_bloqueios (tipo, descricao, data, hora_inicio, hora_fim, profissional_id, ativo) VALUES (:tipo, :descricao, :data, :hora_inicio, :hora_fim, :profissional_id, :ativo)',
            $this->params($dados)
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $dados): void
    {
        $params = $this->params($dados);
        $params['id'] = $id;

        $this->execute(
            'UPDATE agenda_bloqueios SET tipo = :tipo, descricao = :descricao, data = :data, hora_inicio = :hora_inicio, hora_fim = :hora_fim, profissional_id = :profissional_id, ativo = :ativo WHERE id = :id',
            $params
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM agenda_bloqueios WHERE id = :id', ['id' => $id]);
    }

    public function findConflito(string $data, string $horaInicio, string $horaFim, ?int $profissionalId = null): ?array
    {
        return $this->fetchOne(
            'SELECT b.*, p.nome AS profissional_nome FROM agenda_bloqueios b LEFT JOIN profissionais p ON p.id = b.profissional_id WHERE b.ativo = 1 AND b.data = :data AND (b.profissional_id IS NULL OR b.profissional_id = :profissional_id) AND (b.hora_inicio IS NULL OR b.hora_fim IS NULL OR (:hora_inicio < b.hora_fim AND :hora_fim > b.hora_inicio)) ORDER BY b.profissional_id DESC, b.hora_inicio ASC LIMIT 1',
            [
                'data' => $data,
                'hora_inicio' => $horaInicio,
                'hora_fim' => $horaFim,
                'profissional_id' => $profissionalId,
            ]
        );
    }

    private function params(array $dados): array
    {
        return [
            'tipo' => $dados['tipo'] ?? 'personalizado',
            'descricao' => $dados['descricao'] ?? '',
            'data' => $dados['data'] ?? date('Y-m-d'),
            'hora_inicio' => $dados['hora_inicio'] ?? null,
            'hora_fim' => $dados['hora_fim'] ?? null,
            'profissional_id' => !empty($dados['profissional_id']) ? (int)$dados['profissional_id'] : null,
            'ativo' => !empty($dados['ativo']) ? 1 : 0,
        ];
    }
}
