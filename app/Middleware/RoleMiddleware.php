<?php
require_once __DIR__ . '/../Services/AuthService.php';

class RoleMiddleware
{
    private AuthService $authService;

    public function __construct(PDO $pdo)
    {
        $this->authService = new AuthService($pdo);
    }

    public function autorizar(array $roles = [], array $permissoes = []): bool
    {
        if (!$this->authService->usuarioLogado()) {
            header('Location: login.php');
            exit;
        }

        if ($roles !== [] && !$this->authService->possuiRole($roles)) {
            $this->redirecionarPadrao();
        }

        if ($permissoes !== [] && !$this->possuiAlgumaPermissao($permissoes)) {
            $this->redirecionarPadrao();
        }

        return true;
    }

    private function possuiAlgumaPermissao(array $permissoes): bool
    {
        foreach ($permissoes as $permissao) {
            if ($this->authService->possuiPermissao($permissao)) {
                return true;
            }
        }

        return false;
    }

    private function redirecionarPadrao(): void
    {
        header('Location: dashboard.php');
        exit;
    }
}
