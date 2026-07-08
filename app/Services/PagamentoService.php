<?php
require_once __DIR__ . '/../Models/Agendamento.php';
require_once __DIR__ . '/../Models/Pagamento.php';

class PagamentoService
{
    private Agendamento $agendamentoModel;
    private Pagamento $pagamentoModel;

    public function __construct(PDO $pdo)
    {
        $this->agendamentoModel = new Agendamento($pdo);
        $this->pagamentoModel = new Pagamento($pdo);
    }

    public function listarFormasAtivas(): array
    {
        return $this->pagamentoModel->listarFormasAtivas();
    }

    public function listarPagamentosPorAgendamento(int $agendamentoId): array
    {
        return $this->pagamentoModel->listarPorAgendamento($agendamentoId);
    }

    public function totalRecebidoPorAgendamento(int $agendamentoId): float
    {
        return $this->pagamentoModel->totalRecebidoPorAgendamento($agendamentoId);
    }

    public function saldoPendentePorAgendamento(array $agendamento): float
    {
        $valorAtendimento = (float)($agendamento['valor_total'] ?? $agendamento['valor'] ?? 0);
        $totalRecebido = $this->totalRecebidoPorAgendamento((int)($agendamento['id'] ?? 0));

        return max(0.0, round($valorAtendimento - $totalRecebido, 2));
    }

    public function registrar(array $dados): int
    {
        $agendamentoId = (int)($dados['agendamento_id'] ?? 0);
        $formaPagamentoId = (int)($dados['forma_pagamento_id'] ?? 0);
        $valor = $this->normalizarValor($dados['valor'] ?? 0);

        $agendamento = $this->agendamentoModel->find($agendamentoId);
        if (!$agendamento) {
            throw new RuntimeException('Agendamento nao encontrado.');
        }

        $this->validarStatusPermitePagamento($agendamento);

        $formaPagamento = $this->pagamentoModel->buscarFormaAtiva($formaPagamentoId);
        if (!$formaPagamento) {
            throw new RuntimeException('Forma de pagamento invalida ou inativa.');
        }

        if ($valor <= 0) {
            throw new RuntimeException('O valor do pagamento deve ser maior que zero.');
        }

        $saldoPendente = $this->saldoPendentePorAgendamento($agendamento);
        if ($saldoPendente <= 0) {
            throw new RuntimeException('Este agendamento ja esta quitado.');
        }

        if ($valor > $saldoPendente) {
            throw new RuntimeException('O valor do pagamento nao pode ultrapassar o saldo pendente.');
        }

        return $this->pagamentoModel->registrar([
            'agendamento_id' => $agendamentoId,
            'forma_pagamento_id' => $formaPagamentoId,
            'valor' => $valor,
            'status' => 'recebido',
            'observacoes' => trim((string)($dados['observacoes'] ?? '')),
        ]);
    }

    private function normalizarValor($valor): float
    {
        if (is_string($valor)) {
            $valor = trim($valor);
            if (str_contains($valor, ',')) {
                $valor = str_replace('.', '', $valor);
                $valor = str_replace(',', '.', $valor);
            }
        }

        return round((float)$valor, 2);
    }

    private function validarStatusPermitePagamento(array $agendamento): void
    {
        $statusBloqueados = [
            $this->agendamentoModel->statusIdPorNomes(['Cancelado']),
            $this->agendamentoModel->statusIdPorNomes(['Faltou']),
        ];
        $statusBloqueados = array_filter($statusBloqueados, static fn($statusId) => $statusId !== null);

        if (in_array((int)($agendamento['status_id'] ?? 0), $statusBloqueados, true)) {
            throw new RuntimeException('Nao e possivel registrar pagamento para agendamento cancelado ou marcado como faltou.');
        }
    }
}
