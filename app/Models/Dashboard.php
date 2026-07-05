<?php
require_once __DIR__ . '/BaseModel.php';

class Dashboard extends BaseModel
{
    public function getKpisHoje(): array
    {
        $agendados = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data = CURDATE() AND status_id <> 5')["total"];
        $concluidos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data = CURDATE() AND status_id = 4')["total"];
        $cancelados = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data = CURDATE() AND status_id = 5')["total"];
        $previsto = (float)$this->fetchOne('SELECT COALESCE(SUM(valor),0) AS total FROM agendamentos WHERE data = CURDATE() AND status_id <> 5')["total"];
        $realizado = (float)$this->fetchOne('SELECT COALESCE(SUM(valor),0) AS total FROM agendamentos WHERE data = CURDATE() AND status_id = 4')["total"];
        $livres = (int)$this->fetchOne('SELECT 48 - COUNT(*) AS total FROM agendamentos WHERE data = CURDATE()')["total"];
        $ocupacao = $agendados > 0 ? round(($agendados / 48) * 100, 1) : 0;

        return [
            'agendados' => $agendados,
            'concluidos' => $concluidos,
            'cancelados' => $cancelados,
            'faturamento_previsto' => $previsto,
            'faturamento_realizado' => $realizado,
            'horarios_livres' => $livres,
            'taxa_ocupacao' => $ocupacao,
        ];
    }

    public function getKpisSemana(): array
    {
        $totalAtendimentos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()')["total"];
        $faturamento = (float)$this->fetchOne('SELECT COALESCE(SUM(valor),0) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() AND status_id <> 5')["total"];
        $novosClientes = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM clientes WHERE criado_em BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()')["total"];
        $procedimentoMaisRealizado = $this->fetchOne('SELECT pr.nome AS nome, COUNT(*) AS total FROM agendamentos a LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY a.procedimento_id ORDER BY total DESC, pr.nome ASC LIMIT 1');
        $profissionalMaisAtendimentos = $this->fetchOne('SELECT pf.nome AS nome, COUNT(*) AS total FROM agendamentos a LEFT JOIN profissionais pf ON pf.id = a.profissional_id WHERE a.data BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() GROUP BY a.profissional_id ORDER BY total DESC, pf.nome ASC LIMIT 1');

        return [
            'total_atendimentos' => $totalAtendimentos,
            'faturamento' => $faturamento,
            'novos_clientes' => $novosClientes,
            'procedimento_mais_realizado' => $procedimentoMaisRealizado ?: ['nome' => 'Nenhum', 'total' => 0],
            'profissional_com_mais_atendimentos' => $profissionalMaisAtendimentos ?: ['nome' => 'Nenhum', 'total' => 0],
        ];
    }

    public function getKpisMes(): array
    {
        $totalClientesAtendidos = (int)$this->fetchOne('SELECT COUNT(DISTINCT cliente_id) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND cliente_id > 0')["total"];
        $totalFaturado = (float)$this->fetchOne('SELECT COALESCE(SUM(valor),0) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND status_id <> 5')["total"];
        $totalAtendimentos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND status_id <> 5')["total"];
        $ticketMedio = $totalAtendimentos > 0 ? round($totalFaturado / $totalAtendimentos, 2) : 0;
        $cancelamentos = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND status_id = 5')["total"];
        $faltas = (int)$this->fetchOne('SELECT COUNT(*) AS total FROM agendamentos WHERE data BETWEEN DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND CURDATE() AND status_id = 6')["total"];
        $taxaCancelamento = $totalAtendimentos > 0 ? round(($cancelamentos / $totalAtendimentos) * 100, 1) : 0;
        $taxaFalta = $totalAtendimentos > 0 ? round(($faltas / $totalAtendimentos) * 100, 1) : 0;

        return [
            'total_clientes_atendidos' => $totalClientesAtendidos,
            'total_faturado' => $totalFaturado,
            'ticket_medio' => $ticketMedio,
            'taxa_cancelamento' => $taxaCancelamento,
            'taxa_falta' => $taxaFalta,
        ];
    }

    public function getProximosAtendimentos(): array
    {
        return $this->fetchAll(
            'SELECT a.id, a.hora_inicio, a.hora_fim, a.data, c.nome AS cliente_nome, p.nome AS profissional_nome, pr.nome AS procedimento_nome, pr.cor_agenda, a.valor, a.status_id, sa.nome AS status_nome FROM agendamentos a LEFT JOIN clientes c ON c.id = a.cliente_id LEFT JOIN profissionais p ON p.id = a.profissional_id LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN status_agendamento sa ON sa.id = a.status_id WHERE a.data = CURDATE() AND a.status_id <> 5 ORDER BY a.hora_inicio ASC LIMIT 6'
        );
    }

    public function getAlertas(): array
    {
        $aniversariantes = $this->fetchAll('SELECT id, nome, aniversario FROM clientes WHERE ativo = 1 AND MONTH(aniversario) = MONTH(CURDATE()) AND DAY(aniversario) = DAY(CURDATE())');
        $semRetorno = $this->fetchAll('SELECT c.id, c.nome, MAX(a.data) AS ultima_data FROM clientes c LEFT JOIN agendamentos a ON a.cliente_id = c.id GROUP BY c.id HAVING MAX(a.data) IS NOT NULL AND MAX(a.data) < DATE_SUB(CURDATE(), INTERVAL 90 DAY) ORDER BY ultima_data ASC LIMIT 5');
        $procedimentosInativos = $this->fetchAll('SELECT id, nome FROM procedimentos WHERE ativo = 0 ORDER BY nome ASC LIMIT 5');
        $profissionaisInativos = $this->fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 0 ORDER BY nome ASC LIMIT 5');

        return [
            'aniversariantes' => $aniversariantes,
            'sem_retorno' => $semRetorno,
            'procedimentos_inativos' => $procedimentosInativos,
            'profissionais_inativos' => $profissionaisInativos,
        ];
    }
}
