<?php
require_once __DIR__ . '/BaseModel.php';

class CaixaMovimentacao extends BaseModel
{
    public function listarPorCaixa(int $caixaId): array
    {
        if ($caixaId <= 0) {
            return [];
        }

        return $this->fetchAll(
            'SELECT * FROM caixa_movimentacoes WHERE caixa_id = :caixa_id ORDER BY criado_em ASC, id ASC',
            ['caixa_id' => $caixaId]
        );
    }

    public function registrar(array $dados): int
    {
        $this->execute(
            'INSERT INTO caixa_movimentacoes (caixa_id, tipo, valor, observacoes, criado_por) VALUES (:caixa_id, :tipo, :valor, :observacoes, :criado_por)',
            [
                'caixa_id' => (int)($dados['caixa_id'] ?? 0),
                'tipo' => $dados['tipo'] ?? 'ajuste',
                'valor' => (float)($dados['valor'] ?? 0),
                'observacoes' => $dados['observacoes'] ?? '',
                'criado_por' => !empty($dados['criado_por']) ? (int)$dados['criado_por'] : null,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function totalPorTipo(int $caixaId, string $tipo): float
    {
        if ($caixaId <= 0) {
            return 0.0;
        }

        $resultado = $this->fetchOne(
            'SELECT COALESCE(SUM(valor), 0) AS total FROM caixa_movimentacoes WHERE caixa_id = :caixa_id AND tipo = :tipo',
            [
                'caixa_id' => $caixaId,
                'tipo' => $tipo,
            ]
        );

        return (float)($resultado['total'] ?? 0);
    }
}
