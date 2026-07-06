<?php
require_once __DIR__ . '/BaseModel.php';

class CaixaDiario extends BaseModel
{
    public function obterPorData(string $data): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM caixas_diarios WHERE data_caixa = :data_caixa LIMIT 1',
            ['data_caixa' => $data]
        );
    }

    public function caixaAbertoHoje(): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM caixas_diarios WHERE data_caixa = CURDATE() AND status = :status LIMIT 1',
            ['status' => 'aberto']
        );
    }

    public function abrir(array $dados): int
    {
        $this->execute(
            'INSERT INTO caixas_diarios (data_caixa, status, saldo_inicial, aberto_em, aberto_por, observacoes) VALUES (:data_caixa, :status, :saldo_inicial, :aberto_em, :aberto_por, :observacoes)',
            [
                'data_caixa' => $dados['data_caixa'] ?? date('Y-m-d'),
                'status' => 'aberto',
                'saldo_inicial' => (float)($dados['saldo_inicial'] ?? 0),
                'aberto_em' => $dados['aberto_em'] ?? date('Y-m-d H:i:s'),
                'aberto_por' => !empty($dados['aberto_por']) ? (int)$dados['aberto_por'] : null,
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function fechar(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE caixas_diarios SET status = :status, saldo_final = :saldo_final, fechado_em = :fechado_em, fechado_por = :fechado_por, observacoes = :observacoes WHERE id = :id',
            [
                'id' => $id,
                'status' => 'fechado',
                'saldo_final' => (float)($dados['saldo_final'] ?? 0),
                'fechado_em' => $dados['fechado_em'] ?? date('Y-m-d H:i:s'),
                'fechado_por' => !empty($dados['fechado_por']) ? (int)$dados['fechado_por'] : null,
                'observacoes' => $dados['observacoes'] ?? '',
            ]
        );
    }
}
