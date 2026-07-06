<?php
require_once __DIR__ . '/../Models/CaixaDiario.php';
require_once __DIR__ . '/../Models/CaixaMovimentacao.php';

class CaixaService
{
    private PDO $pdo;
    private CaixaDiario $caixaDiarioModel;
    private CaixaMovimentacao $caixaMovimentacaoModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->caixaDiarioModel = new CaixaDiario($pdo);
        $this->caixaMovimentacaoModel = new CaixaMovimentacao($pdo);
    }

    public function caixaDoDia(?string $data = null): ?array
    {
        return $this->caixaDiarioModel->obterPorData($data ?? date('Y-m-d'));
    }

    public function abrirCaixa(array $dados): int
    {
        $dataCaixa = $dados['data_caixa'] ?? date('Y-m-d');
        if ($this->caixaDiarioModel->obterPorData($dataCaixa)) {
            throw new RuntimeException('Ja existe caixa para esta data.');
        }

        $saldoInicial = $this->normalizarValor($dados['saldo_inicial'] ?? 0, 'O saldo inicial deve ser um numero valido.');
        if ($saldoInicial < 0) {
            throw new RuntimeException('O saldo inicial nao pode ser negativo.');
        }

        return $this->caixaDiarioModel->abrir([
            'data_caixa' => $dataCaixa,
            'saldo_inicial' => $saldoInicial,
            'aberto_por' => $dados['aberto_por'] ?? null,
            'observacoes' => trim((string)($dados['observacoes'] ?? '')),
        ]);
    }

    public function registrarMovimentacao(array $dados): int
    {
        $caixaId = (int)($dados['caixa_id'] ?? 0);
        $tipo = (string)($dados['tipo'] ?? '');
        $valor = $this->normalizarValor($dados['valor'] ?? 0, 'O valor da movimentacao deve ser um numero valido.');

        if (!in_array($tipo, ['reforco', 'sangria'], true)) {
            throw new RuntimeException('Tipo de movimentacao invalido.');
        }

        $caixa = $this->caixaDiarioModel->caixaAbertoHoje();
        if (!$caixa || (int)$caixa['id'] !== $caixaId) {
            throw new RuntimeException('Caixa aberto nao encontrado.');
        }

        if ($valor <= 0) {
            throw new RuntimeException('O valor da movimentacao deve ser maior que zero.');
        }

        return $this->caixaMovimentacaoModel->registrar([
            'caixa_id' => $caixaId,
            'tipo' => $tipo,
            'valor' => $valor,
            'observacoes' => trim((string)($dados['observacoes'] ?? '')),
            'criado_por' => $dados['criado_por'] ?? null,
        ]);
    }

    public function fecharCaixa(array $dados): void
    {
        $caixaId = (int)($dados['caixa_id'] ?? 0);
        $caixa = $this->caixaDiarioModel->caixaAbertoHoje();
        if (!$caixa || (int)$caixa['id'] !== $caixaId) {
            throw new RuntimeException('Caixa aberto nao encontrado.');
        }

        $saldoFinal = $this->normalizarValor($dados['saldo_final'] ?? 0, 'O saldo final deve ser um numero valido.');
        if ($saldoFinal < 0) {
            throw new RuntimeException('O saldo final nao pode ser negativo.');
        }

        $this->caixaDiarioModel->fechar($caixaId, [
            'saldo_final' => $saldoFinal,
            'fechado_por' => $dados['fechado_por'] ?? null,
            'observacoes' => trim((string)($dados['observacoes'] ?? '')),
        ]);
    }

    public function resumo(array $caixa): array
    {
        $caixaId = (int)($caixa['id'] ?? 0);
        $recebidosPorForma = $this->recebidosPorForma((string)($caixa['data_caixa'] ?? date('Y-m-d')));
        $totalRecebido = array_sum(array_map(static fn($item) => (float)($item['total'] ?? 0), $recebidosPorForma));
        $totalReforcos = $this->caixaMovimentacaoModel->totalPorTipo($caixaId, 'reforco');
        $totalSangrias = $this->caixaMovimentacaoModel->totalPorTipo($caixaId, 'sangria');
        $saldoEsperado = round((float)($caixa['saldo_inicial'] ?? 0) + $totalRecebido + $totalReforcos - $totalSangrias, 2);
        $saldoFinal = isset($caixa['saldo_final']) ? (float)$caixa['saldo_final'] : null;

        return [
            'recebidos_por_forma' => $recebidosPorForma,
            'total_recebido' => $totalRecebido,
            'total_reforcos' => $totalReforcos,
            'total_sangrias' => $totalSangrias,
            'saldo_esperado' => $saldoEsperado,
            'saldo_final' => $saldoFinal,
            'diferenca' => $saldoFinal === null ? null : round($saldoFinal - $saldoEsperado, 2),
            'movimentacoes' => $this->caixaMovimentacaoModel->listarPorCaixa($caixaId),
        ];
    }

    private function recebidosPorForma(string $data): array
    {
        if (!$this->tabelaExiste('pagamentos') || !$this->tabelaExiste('formas_pagamento')) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT fp.nome AS forma_pagamento_nome, COALESCE(SUM(p.valor), 0) AS total
             FROM pagamentos p
             INNER JOIN agendamentos a ON a.id = p.agendamento_id
             LEFT JOIN formas_pagamento fp ON fp.id = p.forma_pagamento_id
             WHERE a.data = :data_caixa AND p.status = :status
             GROUP BY p.forma_pagamento_id, fp.nome
             ORDER BY fp.nome ASC'
        );
        $stmt->execute([
            'data_caixa' => $data,
            'status' => 'recebido',
        ]);

        return $stmt->fetchAll();
    }

    private function tabelaExiste(string $nome): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) AS total
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :nome'
            );
            $stmt->execute(['nome' => $nome]);
            $resultado = $stmt->fetch();

            return (int)($resultado['total'] ?? 0) > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    private function normalizarValor($valor, string $mensagemInvalido): float
    {
        if (is_string($valor)) {
            $valor = trim($valor);
            if (str_contains($valor, ',')) {
                $valor = str_replace('.', '', $valor);
                $valor = str_replace(',', '.', $valor);
            }
        }

        if (!is_numeric($valor)) {
            throw new RuntimeException($mensagemInvalido);
        }

        return round((float)$valor, 2);
    }
}
