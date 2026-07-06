<?php
require_once __DIR__ . '/../Models/Role.php';
require_once __DIR__ . '/../Models/Usuario.php';

class AuthService
{
    private PDO $pdo;
    private Role $roleModel;
    private Usuario $usuarioModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->roleModel = new Role($pdo);
        $this->usuarioModel = new Usuario($pdo);
    }

    public function usuarioLogado(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $usuario = $_SESSION['user_data'] ?? null;

        if (!is_array($usuario)) {
            $usuario = $this->usuarioModel->findById((int)$_SESSION['user_id']);
            if (!$usuario) {
                return null;
            }
        }

        $this->sincronizarSessao($usuario);
        return $_SESSION['user_data'] ?? $usuario;
    }

    public function login(array $usuario): void
    {
        $this->sincronizarSessao($usuario);
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public function possuiRole($roles): bool
    {
        $usuario = $this->usuarioLogado();
        if (!$usuario) {
            return false;
        }

        $roleName = $this->obterNomeCargo($usuario);
        $rolesList = is_array($roles) ? $roles : [$roles];

        return in_array($roleName, $rolesList, true);
    }

    public function possuiPermissao($permissoes): bool
    {
        $usuario = $this->usuarioLogado();
        if (!$usuario) {
            return false;
        }

        $roleName = $this->obterNomeCargo($usuario);
        $permissoesList = is_array($permissoes) ? $permissoes : [$permissoes];
        $permissoesUsuario = $this->permissoesPorCargo($roleName);

        foreach ($permissoesList as $permissao) {
            if (in_array($permissao, $permissoesUsuario, true)) {
                return true;
            }
        }

        return false;
    }

    public function exigirRole($roles): void
    {
        if (!$this->possuiRole($roles)) {
            header('Location: dashboard.php');
            exit;
        }
    }

    public function exigirPermissao($permissoes): void
    {
        if (!$this->possuiPermissao($permissoes)) {
            header('Location: dashboard.php');
            exit;
        }
    }

    private function sincronizarSessao(array $usuario): void
    {
        $roleName = $this->obterNomeCargo($usuario);
        $permissoes = $this->permissoesPorCargo($roleName);

        $_SESSION['user_id'] = (int)($usuario['id'] ?? 0);
        $_SESSION['user_nome'] = $usuario['nome'] ?? '';
        $_SESSION['user_email'] = $usuario['email'] ?? '';
        $_SESSION['user_role_id'] = (int)($usuario['role_id'] ?? 0);
        $_SESSION['user_role_nome'] = $roleName;
        $_SESSION['user_permissions'] = $permissoes;
        $_SESSION['user_data'] = [
            'id' => (int)($usuario['id'] ?? 0),
            'nome' => $usuario['nome'] ?? '',
            'email' => $usuario['email'] ?? '',
            'role_id' => (int)($usuario['role_id'] ?? 0),
            'role_nome' => $roleName,
            'permissions' => $permissoes,
        ];
    }

    private function obterNomeCargo(array $usuario): string
    {
        if (!empty($usuario['role_nome'])) {
            return $usuario['role_nome'];
        }

        if (!empty($usuario['role_id'])) {
            $role = $this->roleModel->find((int)$usuario['role_id']);
            if ($role) {
                return $role['nome'];
            }
        }

        return 'SemPermissao';
    }

    private function permissoesPorCargo(?string $cargo): array
    {
        return match ($cargo) {
            'Recepcionista' => ['dashboard', 'agenda', 'clientes', 'procedimentos', 'profissionais', 'configuracoes', 'minha_agenda', 'meus_clientes'],
            'Profissional' => ['dashboard', 'minha_agenda', 'meus_clientes'],
            'Administrador' => ['dashboard', 'agenda', 'clientes', 'procedimentos', 'profissionais', 'configuracoes', 'minha_agenda', 'meus_clientes'],
            default => [],
        };
    }
}
