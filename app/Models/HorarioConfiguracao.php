<?php
require_once __DIR__ . '/BaseModel.php';

class HorarioConfiguracao extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM configuracoes_horarios ORDER BY dia_semana ASC');
    }

    public function findPorDia(int $diaSemana): ?array
    {
        return $this->fetchOne('SELECT * FROM configuracoes_horarios WHERE dia_semana = :dia_semana LIMIT 1', [
            'dia_semana' => $diaSemana,
        ]);
    }

    public function salvarDia(int $diaSemana, array $dados): void
    {
        $existente = $this->findPorDia($diaSemana);
        $params = [
            'dia_semana' => $diaSemana,
            'aberto' => !empty($dados['aberto']) ? 1 : 0,
            'hora_inicio' => $dados['hora_inicio'] ?? null,
            'hora_fim' => $dados['hora_fim'] ?? null,
            'almoco_inicio' => $dados['almoco_inicio'] ?? null,
            'almoco_fim' => $dados['almoco_fim'] ?? null,
            'intervalo_agendamentos' => max(5, (int)($dados['intervalo_agendamentos'] ?? 30)),
            'tempo_limpeza' => max(0, (int)($dados['tempo_limpeza'] ?? 0)),
        ];

        if ($existente) {
            $this->execute(
                'UPDATE configuracoes_horarios SET aberto = :aberto, hora_inicio = :hora_inicio, hora_fim = :hora_fim, almoco_inicio = :almoco_inicio, almoco_fim = :almoco_fim, intervalo_agendamentos = :intervalo_agendamentos, tempo_limpeza = :tempo_limpeza WHERE dia_semana = :dia_semana',
                $params
            );
            return;
        }

        $this->execute(
            'INSERT INTO configuracoes_horarios (dia_semana, aberto, hora_inicio, hora_fim, almoco_inicio, almoco_fim, intervalo_agendamentos, tempo_limpeza) VALUES (:dia_semana, :aberto, :hora_inicio, :hora_fim, :almoco_inicio, :almoco_fim, :intervalo_agendamentos, :tempo_limpeza)',
            $params
        );
    }
}
