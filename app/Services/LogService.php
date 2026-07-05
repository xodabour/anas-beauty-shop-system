<?php
require_once __DIR__ . '/../Models/Log.php';

class LogService
{
    private Log $logModel;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logModel = new Log($pdo);
    }

    public function registrar($usuario, string $modulo, string $acao, ?string $entidade = null, ?int $entidadeId = null, ?string $descricao = null): void
    {
        try {
            $usuarioId = $this->resolverUsuarioId($usuario);

            $this->logModel->create([
                'usuario_id' => $usuarioId,
                'modulo' => $modulo,
                'acao' => $acao,
                'entidade' => $entidade,
                'entidade_id' => $entidadeId,
                'descricao' => $descricao ?? '',
                'ip' => $this->ipCliente(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 500) : null,
            ]);
        } catch (Throwable $e) {
            error_log('Falha ao registrar log de auditoria: ' . $e->getMessage());
        }
    }

    public function listar(array $filters = []): array
    {
        return $this->logModel->search($filters);
    }

    public function visualizar(int $id): ?array
    {
        return $this->logModel->find($id);
    }

    private function ipCliente(): ?string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = explode(',', $_SERVER[$header])[0];
                return substr(trim($ip), 0, 45);
            }
        }

        return null;
    }

    private function resolverUsuarioId($usuario): ?int
    {
        if (is_array($usuario) && !empty($usuario['id'])) {
            return (int)$usuario['id'];
        }

        if (is_object($usuario) && !empty($usuario->id)) {
            return (int)$usuario->id;
        }

        if (is_int($usuario) || is_string($usuario)) {
            return (int)$usuario;
        }

        if (!empty($_SESSION['user_data']['id'])) {
            return (int)$_SESSION['user_data']['id'];
        }

        if (!empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        return null;
    }
}
