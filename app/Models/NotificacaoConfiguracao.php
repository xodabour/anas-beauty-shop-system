<?php
require_once __DIR__ . '/BaseModel.php';

class NotificacaoConfiguracao extends BaseModel
{
    public function findPrimeira(): ?array
    {
        return $this->fetchOne('SELECT * FROM notificacoes_config ORDER BY id ASC LIMIT 1');
    }

    public function salvar(array $dados): void
    {
        $existente = $this->findPrimeira();
        $params = [
            'lembrar_cliente' => !empty($dados['lembrar_cliente']) ? 1 : 0,
            'horas_antes' => max(1, (int)($dados['horas_antes'] ?? 24)),
            'lembrar_profissional' => !empty($dados['lembrar_profissional']) ? 1 : 0,
            'email_ativo' => !empty($dados['email_ativo']) ? 1 : 0,
            'whatsapp_ativo' => !empty($dados['whatsapp_ativo']) ? 1 : 0,
        ];

        if ($existente) {
            $params['id'] = (int)$existente['id'];
            $this->execute(
                'UPDATE notificacoes_config SET lembrar_cliente = :lembrar_cliente, horas_antes = :horas_antes, lembrar_profissional = :lembrar_profissional, email_ativo = :email_ativo, whatsapp_ativo = :whatsapp_ativo WHERE id = :id',
                $params
            );
            return;
        }

        $this->execute(
            'INSERT INTO notificacoes_config (lembrar_cliente, horas_antes, lembrar_profissional, email_ativo, whatsapp_ativo) VALUES (:lembrar_cliente, :horas_antes, :lembrar_profissional, :email_ativo, :whatsapp_ativo)',
            $params
        );
    }
}
