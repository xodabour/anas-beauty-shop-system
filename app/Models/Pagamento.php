<?php
require_once __DIR__ . '/BaseModel.php';

class Pagamento extends BaseModel
{
    public function listarFormasAtivas(): array
    {
        return $this->fetchAll(
            'SELECT * FROM formas_pagamento WHERE ativo = 1 ORDER BY nome ASC'
        );
    }

    public function buscarFormaAtiva(int $formaPagamentoId): ?array
    {
        if ($formaPagamentoId <= 0) {
            return null;
        }

        return $this->fetchOne(
            'SELECT * FROM formas_pagamento WHERE id = :id AND ativo = 1 LIMIT 1',
            ['id' => $formaPagamentoId]
        );
    }

    public function listarPorAgendamento(int $agendamentoId): array
    {
        if ($agendamentoId <= 0) {
            return [];
        }

        return $this->fetchAll(
            'SELECT p.*, fp.nome AS forma_pagamento_nome, fp.slug AS forma_pagamento_slug FROM pagamentos p LEFT JOIN formas_pagamento fp ON fp.id = p.forma_pagamento_id WHERE p.agendamento_id = :agendamento_id ORDER BY p.data_pagamento ASC, p.id ASC',
            ['agendamento_id' => $agendamentoId]
        );
    }

    public function totalRecebidoPorAgendamento(int $agendamentoId): float
    {
        if ($agendamentoId <= 0) {
            return 0.0;
        }

        $resultado = $this->fetchOne(
            'SELECT COALESCE(SUM(valor), 0) AS total FROM pagamentos WHERE agendamento_id = :agendamento_id AND status = :status',
            [
                'agendamento_id' => $agendamentoId,
                'status' => 'recebido',
            ]
        );

        return (float)($resultado['total'] ?? 0);
    }

    public function totaisRecebidosPorAgendamentos(array $agendamentoIds): array
    {
        $agendamentoIds = array_values(array_unique(array_filter(array_map('intval', $agendamentoIds), static fn($id) => $id > 0)));
        if (empty($agendamentoIds) || !$this->tabelaExiste('pagamentos')) {
            return [];
        }

        $placeholders = [];
        $params = ['status' => 'recebido'];
        foreach ($agendamentoIds as $index => $agendamentoId) {
            $param = 'id' . $index;
            $placeholders[] = ':' . $param;
            $params[$param] = $agendamentoId;
        }

        $linhas = $this->fetchAll(
            'SELECT agendamento_id, COALESCE(SUM(valor), 0) AS total
             FROM pagamentos
             WHERE status = :status AND agendamento_id IN (' . implode(',', $placeholders) . ')
             GROUP BY agendamento_id',
            $params
        );

        $totais = [];
        foreach ($linhas as $linha) {
            $totais[(int)$linha['agendamento_id']] = (float)$linha['total'];
        }

        return $totais;
    }

    public function registrar(array $dados): int
    {
        $this->execute(
            'INSERT INTO pagamentos (agendamento_id, forma_pagamento_id, valor, status, data_pagamento, observacoes) VALUES (:agendamento_id, :forma_pagamento_id, :valor, :status, :data_pagamento, :observacoes)',
            [
                'agendamento_id' => (int)($dados['agendamento_id'] ?? 0),
                'forma_pagamento_id' => (int)($dados['forma_pagamento_id'] ?? 0),
                'valor' => (float)($dados['valor'] ?? 0),
                'status' => $dados['status'] ?? 'recebido',
                'data_pagamento' => $dados['data_pagamento'] ?? date('Y-m-d H:i:s'),
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    private function tabelaExiste(string $nome): bool
    {
        try {
            $resultado = $this->fetchOne(
                'SELECT 1
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :nome
                 LIMIT 1',
                ['nome' => $nome]
            );

            return $resultado !== null;
        } catch (Throwable $e) {
            return false;
        }
    }
}
