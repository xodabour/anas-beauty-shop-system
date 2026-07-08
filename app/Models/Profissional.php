<?php
require_once __DIR__ . '/BaseModel.php';

class Profissional extends BaseModel
{
    private const COR_PADRAO = '#EC4899';
    private const CORES_PERMITIDAS = ['#EC4899', '#F59E0B', '#10B981', '#3B82F6', '#8B5CF6', '#64748B'];

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM profissionais WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM profissionais WHERE email = :email LIMIT 1', ['email' => $email]);
    }

    public function findByUsuarioId(int $usuarioId): ?array
    {
        if ($usuarioId <= 0 || !$this->temColunaUsuarioId()) {
            return null;
        }

        return $this->fetchOne('SELECT * FROM profissionais WHERE usuario_id = :usuario_id LIMIT 1', ['usuario_id' => $usuarioId]);
    }

    public function resolverPorUsuario(array $usuario): ?array
    {
        $profissional = $this->findByUsuarioId((int)($usuario['id'] ?? 0));
        if ($profissional) {
            return $profissional;
        }

        $email = trim((string)($usuario['email'] ?? ''));
        if ($email === '') {
            return null;
        }

        return $this->findByEmail($email);
    }

    public function search(string $termo): array
    {
        if ($termo === '') {
            return $this->all();
        }

        return $this->fetchAll(
            'SELECT * FROM profissionais WHERE ativo = 1 AND (nome LIKE :search OR telefone LIKE :search OR email LIKE :search) ORDER BY nome ASC',
            ['search' => '%' . $termo . '%']
        );
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO profissionais (nome, telefone, email, cor_agenda, ativo) VALUES (:nome, :telefone, :email, :cor_agenda, :ativo)',
            [
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'email' => $dados['email'] ?? '',
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function validarDados(array $entrada, int $ignorarId = 0): array
    {
        $dados = [
            'nome' => $this->normalizarTexto($entrada['nome'] ?? ''),
            'telefone' => $this->normalizarTelefone($entrada['telefone'] ?? ''),
            'email' => $this->normalizarEmail($entrada['email'] ?? ''),
            'cor_agenda' => $this->normalizarCorAgenda($entrada['cor_agenda'] ?? ''),
            'ativo' => isset($entrada['ativo']) ? 1 : 0,
        ];

        $erros = [];
        $nomeTamanho = function_exists('mb_strlen') ? mb_strlen($dados['nome']) : strlen($dados['nome']);

        if ($dados['nome'] === '') {
            $erros[] = 'O nome do profissional é obrigatório.';
        } elseif ($nomeTamanho < 3) {
            $erros[] = 'O nome do profissional deve ter pelo menos 3 caracteres.';
        }

        if ($dados['telefone'] !== '') {
            if (!preg_match('/^[0-9\s()+-]+$/', $dados['telefone'])) {
                $erros[] = 'O telefone deve conter apenas números, espaços, parênteses, hífen e +.';
            } elseif (strlen($this->somenteDigitos($dados['telefone'])) < 8) {
                $erros[] = 'O telefone deve ter pelo menos 8 números.';
            }
        }

        if ($dados['email'] !== '' && !filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        }

        $duplicado = $this->findDuplicadoPorContato($dados['telefone'], $dados['email'], $ignorarId);
        if ($duplicado !== null) {
            $erros[] = 'Já existe um profissional cadastrado com este telefone ou e-mail.';
        }

        return [
            'dados' => $dados,
            'erros' => $erros,
        ];
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE profissionais SET nome = :nome, telefone = :telefone, email = :email, cor_agenda = :cor_agenda, ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
                'id' => $id,
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'email' => $dados['email'] ?? '',
                'cor_agenda' => $dados['cor_agenda'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );
    }

    public function deactivate(int $id): void
    {
        $this->execute('UPDATE profissionais SET ativo = 0, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', ['id' => $id]);
    }

    public function setStatus(int $id, bool $ativo): void
    {
        $this->execute('UPDATE profissionais SET ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', [
            'id' => $id,
            'ativo' => $ativo ? 1 : 0,
        ]);
    }

    public function possuiAgendamentosFuturos(int $id): bool
    {
        if ($this->temTabelaAgendamentosItens()) {
            $resultadoItens = $this->fetchOne(
                'SELECT 1 FROM agendamentos_itens ai INNER JOIN agendamentos a ON a.id = ai.agendamento_id WHERE ai.profissional_id = :id AND (a.data > CURDATE() OR (a.data = CURDATE() AND ai.hora_inicio >= CURTIME())) LIMIT 1',
                ['id' => $id]
            );

            if ($resultadoItens !== null) {
                return true;
            }
        }

        $resultado = $this->fetchOne(
            'SELECT 1 FROM agendamentos WHERE profissional_id = :id AND data >= CURDATE() LIMIT 1',
            ['id' => $id]
        );

        return $resultado !== null;
    }

    public function listarProcedimentos(int $profissionalId, bool $apenasAtivos = true): array
    {
        if ($profissionalId <= 0 || !$this->temTabelaProfissionaisProcedimentos()) {
            return [];
        }

        $ativoSql = $apenasAtivos ? ' AND pp.ativo = 1 AND pr.ativo = 1' : '';

        return $this->fetchAll(
            'SELECT pr.*, c.nome AS categoria_nome, pp.ativo AS vinculo_ativo, pp.criado_em AS vinculo_criado_em FROM profissionais_procedimentos pp INNER JOIN procedimentos pr ON pr.id = pp.procedimento_id LEFT JOIN categorias_procedimentos c ON c.id = pr.categoria_id WHERE pp.profissional_id = :profissional_id' . $ativoSql . ' ORDER BY pr.nome ASC',
            ['profissional_id' => $profissionalId]
        );
    }

    public function listarProfissionaisPorProcedimento(int $procedimentoId, bool $apenasAtivos = true): array
    {
        if ($procedimentoId <= 0 || !$this->temTabelaProfissionaisProcedimentos()) {
            return [];
        }

        $ativoSql = $apenasAtivos ? ' AND pp.ativo = 1 AND p.ativo = 1' : '';

        return $this->fetchAll(
            'SELECT p.*, pp.ativo AS vinculo_ativo, pp.criado_em AS vinculo_criado_em FROM profissionais_procedimentos pp INNER JOIN profissionais p ON p.id = pp.profissional_id WHERE pp.procedimento_id = :procedimento_id' . $ativoSql . ' ORDER BY p.nome ASC',
            ['procedimento_id' => $procedimentoId]
        );
    }

    public function executaProcedimento(int $profissionalId, int $procedimentoId): bool
    {
        if ($profissionalId <= 0 || $procedimentoId <= 0) {
            return false;
        }

        if (!$this->temTabelaProfissionaisProcedimentos()) {
            return true;
        }

        $vinculo = $this->fetchOne(
            'SELECT 1 FROM profissionais_procedimentos WHERE profissional_id = :profissional_id AND procedimento_id = :procedimento_id AND ativo = 1 LIMIT 1',
            [
                'profissional_id' => $profissionalId,
                'procedimento_id' => $procedimentoId,
            ]
        );

        return $vinculo !== null;
    }

    private function temColunaUsuarioId(): bool
    {
        static $temColuna = null;

        if ($temColuna !== null) {
            return $temColuna;
        }

        $coluna = $this->fetchOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column LIMIT 1',
            ['table' => 'profissionais', 'column' => 'usuario_id']
        );

        $temColuna = $coluna !== null;
        return $temColuna;
    }

    private function temTabelaProfissionaisProcedimentos(): bool
    {
        static $temTabela = null;

        if ($temTabela !== null) {
            return $temTabela;
        }

        $tabela = $this->fetchOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1',
            ['table' => 'profissionais_procedimentos']
        );

        $temTabela = $tabela !== null;
        return $temTabela;
    }

    private function temTabelaAgendamentosItens(): bool
    {
        static $temTabela = null;

        if ($temTabela !== null) {
            return $temTabela;
        }

        $tabela = $this->fetchOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1',
            ['table' => 'agendamentos_itens']
        );

        $temTabela = $tabela !== null;
        return $temTabela;
    }

    private function findDuplicadoPorContato(string $telefone, string $email, int $ignorarId = 0): ?array
    {
        $telefoneDigitos = $this->somenteDigitos($telefone);

        if ($telefoneDigitos === '' && $email === '') {
            return null;
        }

        $profissionais = $this->fetchAll(
            'SELECT id, nome, telefone, email FROM profissionais WHERE id <> :id',
            ['id' => max(0, $ignorarId)]
        );

        foreach ($profissionais as $profissional) {
            if ($email !== '' && strtolower(trim((string)($profissional['email'] ?? ''))) === $email) {
                return $profissional;
            }

            if ($telefoneDigitos !== '' && $this->somenteDigitos($profissional['telefone'] ?? '') === $telefoneDigitos) {
                return $profissional;
            }
        }

        return null;
    }

    private function normalizarTexto($valor): string
    {
        return preg_replace('/\s+/', ' ', trim((string)$valor));
    }

    private function normalizarTelefone($valor): string
    {
        return preg_replace('/\s+/', ' ', trim((string)$valor));
    }

    private function normalizarEmail($valor): string
    {
        return strtolower(trim((string)$valor));
    }

    private function normalizarCorAgenda($valor): string
    {
        $cor = strtoupper(trim((string)$valor));
        return in_array($cor, self::CORES_PERMITIDAS, true) ? $cor : self::COR_PADRAO;
    }

    private function somenteDigitos($valor): string
    {
        return preg_replace('/\D+/', '', (string)$valor);
    }
}
