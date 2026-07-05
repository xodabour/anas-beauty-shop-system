<?php
require_once __DIR__ . '/BaseModel.php';

class Log extends BaseModel
{
    public function create(array $dados): int
    {
        $this->execute(
            'INSERT INTO logs (usuario_id, modulo, acao, entidade, entidade_id, descricao, ip, user_agent) VALUES (:usuario_id, :modulo, :acao, :entidade, :entidade_id, :descricao, :ip, :user_agent)',
            [
                'usuario_id' => $dados['usuario_id'] ?? null,
                'modulo' => $dados['modulo'] ?? '',
                'acao' => $dados['acao'] ?? '',
                'entidade' => $dados['entidade'] ?? null,
                'entidade_id' => $dados['entidade_id'] ?? null,
                'descricao' => $dados['descricao'] ?? '',
                'ip' => $dados['ip'] ?? null,
                'user_agent' => $dados['user_agent'] ?? null,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT l.*, u.nome AS usuario_nome FROM logs l LEFT JOIN usuarios u ON u.id = l.usuario_id WHERE l.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function search(array $filters = []): array
    {
        $sql = 'SELECT l.*, u.nome AS usuario_nome FROM logs l LEFT JOIN usuarios u ON u.id = l.usuario_id WHERE 1=1';
        $params = [];

        if (!empty($filters['usuario'])) {
            $sql .= ' AND l.usuario_id = :usuario_id';
            $params['usuario_id'] = (int)$filters['usuario'];
        }

        if (!empty($filters['modulo'])) {
            $sql .= ' AND l.modulo = :modulo';
            $params['modulo'] = $filters['modulo'];
        }

        if (!empty($filters['acao'])) {
            $sql .= ' AND l.acao = :acao';
            $params['acao'] = $filters['acao'];
        }

        if (!empty($filters['data_inicio'])) {
            $sql .= ' AND l.criado_em >= :data_inicio';
            $params['data_inicio'] = $filters['data_inicio'] . ' 00:00:00';
        }

        if (!empty($filters['data_fim'])) {
            $sql .= ' AND l.criado_em <= :data_fim';
            $params['data_fim'] = $filters['data_fim'] . ' 23:59:59';
        }

        if (empty($filters['data_inicio']) && empty($filters['data_fim']) && !empty($filters['periodo'])) {
            $periodo = max(1, (int)$filters['periodo']);
            $sql .= ' AND l.criado_em >= DATE_SUB(CURDATE(), INTERVAL ' . $periodo . ' DAY)';
        }

        $sql .= ' ORDER BY l.criado_em DESC LIMIT 200';

        return $this->fetchAll($sql, $params);
    }
}
