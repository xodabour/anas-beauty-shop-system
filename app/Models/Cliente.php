<?php
require_once __DIR__ . '/BaseModel.php';

class Cliente extends BaseModel
{
    public function all(bool $incluirInativos = false): array
    {
        if ($incluirInativos) {
            return $this->fetchAll('SELECT * FROM clientes ORDER BY ativo DESC, nome ASC');
        }

        return $this->fetchAll('SELECT * FROM clientes WHERE ativo = 1 ORDER BY nome ASC');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM clientes WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function search(string $termo, bool $incluirInativos = false): array
    {
        if ($termo === '') {
            return $this->all($incluirInativos);
        }

        $ativoSql = $incluirInativos ? '' : 'ativo = 1 AND ';
        return $this->fetchAll(
            'SELECT * FROM clientes WHERE ' . $ativoSql . '(nome LIKE :search OR telefone LIKE :search OR whatsapp LIKE :search) ORDER BY ativo DESC, nome ASC',
            ['search' => '%' . $termo . '%']
        );
    }

    public function searchPaginado(string $termo, bool $incluirInativos = false, int $limite = 20, int $offset = 0): array
    {
        $limite = max(1, $limite);
        $offset = max(0, $offset);
        $ativoSql = $incluirInativos ? '' : 'ativo = 1 AND ';
        $whereSql = $termo === '' ? ($incluirInativos ? '' : 'WHERE ativo = 1') : 'WHERE ' . $ativoSql . '(nome LIKE :search OR telefone LIKE :search OR whatsapp LIKE :search)';
        $params = [];

        if ($termo !== '') {
            $params['search'] = '%' . $termo . '%';
        }

        $total = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM clientes ' . $whereSql,
            $params
        );

        $clientes = $this->fetchAll(
            'SELECT * FROM clientes ' . $whereSql . ' ORDER BY nome ASC LIMIT ' . $limite . ' OFFSET ' . $offset,
            $params
        );

        return [
            'dados' => $clientes,
            'total' => (int)($total['total'] ?? 0),
        ];
    }

    public function searchPorProfissional(string $termo, int $profissionalId): array
    {
        $join = $this->temTabelaAgendamentosItens()
            ? ' INNER JOIN agendamentos a ON a.cliente_id = c.id INNER JOIN agendamentos_itens ai ON ai.agendamento_id = a.id'
            : ' INNER JOIN agendamentos a ON a.cliente_id = c.id';
        $campoProfissional = $this->temTabelaAgendamentosItens() ? 'ai.profissional_id' : 'a.profissional_id';
        $sql = 'SELECT DISTINCT c.* FROM clientes c' . $join . ' WHERE c.ativo = 1 AND ' . $campoProfissional . ' = :profissional_id';
        $params = ['profissional_id' => $profissionalId];

        if ($termo !== '') {
            $sql .= ' AND (c.nome LIKE :search OR c.telefone LIKE :search OR c.whatsapp LIKE :search)';
            $params['search'] = '%' . $termo . '%';
        }

        $sql .= ' ORDER BY c.nome ASC';
        return $this->fetchAll($sql, $params);
    }

    public function searchPorProfissionalPaginado(string $termo, int $profissionalId, int $limite = 20, int $offset = 0): array
    {
        $limite = max(1, $limite);
        $offset = max(0, $offset);
        $join = $this->temTabelaAgendamentosItens()
            ? ' INNER JOIN agendamentos a ON a.cliente_id = c.id INNER JOIN agendamentos_itens ai ON ai.agendamento_id = a.id'
            : ' INNER JOIN agendamentos a ON a.cliente_id = c.id';
        $campoProfissional = $this->temTabelaAgendamentosItens() ? 'ai.profissional_id' : 'a.profissional_id';
        $whereSql = 'WHERE c.ativo = 1 AND ' . $campoProfissional . ' = :profissional_id';
        $params = ['profissional_id' => $profissionalId];

        if ($termo !== '') {
            $whereSql .= ' AND (c.nome LIKE :search OR c.telefone LIKE :search OR c.whatsapp LIKE :search)';
            $params['search'] = '%' . $termo . '%';
        }

        $total = $this->fetchOne(
            'SELECT COUNT(DISTINCT c.id) AS total FROM clientes c' . $join . ' ' . $whereSql,
            $params
        );

        $clientes = $this->fetchAll(
            'SELECT DISTINCT c.* FROM clientes c' . $join . ' ' . $whereSql . ' ORDER BY c.nome ASC LIMIT ' . $limite . ' OFFSET ' . $offset,
            $params
        );

        return [
            'dados' => $clientes,
            'total' => (int)($total['total'] ?? 0),
        ];
    }

    public function pertenceAoProfissional(int $clienteId, int $profissionalId): bool
    {
        if ($this->temTabelaAgendamentosItens()) {
            $resultadoItens = $this->fetchOne(
                'SELECT 1 FROM agendamentos a INNER JOIN agendamentos_itens ai ON ai.agendamento_id = a.id WHERE a.cliente_id = :cliente_id AND ai.profissional_id = :profissional_id LIMIT 1',
                ['cliente_id' => $clienteId, 'profissional_id' => $profissionalId]
            );

            if ($resultadoItens !== null) {
                return true;
            }
        }

        $resultado = $this->fetchOne(
            'SELECT 1 FROM agendamentos WHERE cliente_id = :cliente_id AND profissional_id = :profissional_id LIMIT 1',
            ['cliente_id' => $clienteId, 'profissional_id' => $profissionalId]
        );

        return $resultado !== null;
    }

    public function create(array $dados): int
    {
        $stmt = $this->execute(
            'INSERT INTO clientes (nome, telefone, whatsapp, instagram, aniversario, observacoes, ativo) VALUES (:nome, :telefone, :whatsapp, :instagram, :aniversario, :observacoes, :ativo)',
            [
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'aniversario' => $dados['aniversario'] ?? null,
                'observacoes' => $dados['observacoes'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );

        return (int)$this->pdo->lastInsertId();
    }

    public function validarDados(array $entrada, int $ignorarId = 0): array
    {
        $dados = [
            'nome' => $this->normalizarTexto($entrada['nome'] ?? ''),
            'telefone' => $this->normalizarContato($entrada['telefone'] ?? ''),
            'whatsapp' => $this->normalizarContato($entrada['whatsapp'] ?? ''),
            'instagram' => $this->normalizarInstagram($entrada['instagram'] ?? ''),
            'aniversario' => $this->normalizarAniversario($entrada['aniversario'] ?? ''),
            'observacoes' => trim((string)($entrada['observacoes'] ?? '')),
            'ativo' => isset($entrada['ativo']) ? 1 : 0,
        ];

        $erros = [];
        $nomeTamanho = function_exists('mb_strlen') ? mb_strlen($dados['nome']) : strlen($dados['nome']);

        if ($dados['nome'] === '') {
            $erros[] = 'O nome do cliente e obrigatorio.';
        } elseif ($nomeTamanho < 3) {
            $erros[] = 'O nome do cliente deve ter pelo menos 3 caracteres.';
        }

        foreach (['telefone' => 'telefone', 'whatsapp' => 'WhatsApp'] as $campo => $rotulo) {
            if ($dados[$campo] === '') {
                continue;
            }

            if (!preg_match('/^[0-9\s()+-]+$/', $dados[$campo])) {
                $erros[] = 'O ' . $rotulo . ' deve conter apenas numeros, espacos, parenteses, hifen e +.';
                continue;
            }

            if (strlen($this->somenteDigitos($dados[$campo])) < 8) {
                $erros[] = 'O ' . $rotulo . ' deve ter pelo menos 8 numeros.';
            }
        }

        if (($entrada['aniversario'] ?? '') !== '' && $dados['aniversario'] === null) {
            $erros[] = 'Informe uma data de aniversario valida.';
        } elseif ($dados['aniversario'] !== null && $dados['aniversario'] > date('Y-m-d')) {
            $erros[] = 'A data de aniversario nao pode ser futura.';
        }

        $duplicado = $this->findDuplicadoPorContato($dados['telefone'], $dados['whatsapp'], $ignorarId);
        if ($duplicado !== null) {
            $erros[] = 'Ja existe um cliente cadastrado com este telefone ou WhatsApp.';
        }

        return [
            'dados' => $dados,
            'erros' => $erros,
        ];
    }

    public function update(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE clientes SET nome = :nome, telefone = :telefone, whatsapp = :whatsapp, instagram = :instagram, aniversario = :aniversario, observacoes = :observacoes, ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id',
            [
                'id' => $id,
                'nome' => $dados['nome'],
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'aniversario' => $dados['aniversario'] ?? null,
                'observacoes' => $dados['observacoes'] ?? '',
                'ativo' => $dados['ativo'] ?? 1,
            ]
        );
    }

    public function deactivate(int $id): void
    {
        $this->execute('UPDATE clientes SET ativo = 0, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', ['id' => $id]);
    }

    public function setStatus(int $id, bool $ativo): void
    {
        $this->execute('UPDATE clientes SET ativo = :ativo, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id', [
            'id' => $id,
            'ativo' => $ativo ? 1 : 0,
        ]);
    }

    public function getHistorico(int $clienteId): array
    {
        if ($this->temTabelaAgendamentosItens()) {
            return $this->fetchAll(
                'SELECT a.id, a.data, ai.hora_inicio, ai.hora_fim, ai.valor, a.observacoes, ai.status_id, pr.nome AS procedimento_nome, pf.nome AS profissional_nome, sa.nome AS status_nome
                 FROM agendamentos a
                 INNER JOIN agendamentos_itens ai ON ai.agendamento_id = a.id
                 LEFT JOIN procedimentos pr ON pr.id = ai.procedimento_id
                 LEFT JOIN profissionais pf ON pf.id = ai.profissional_id
                 LEFT JOIN status_agendamento sa ON sa.id = ai.status_id
                 WHERE a.cliente_id = :cliente_id
                 ORDER BY a.data DESC, ai.hora_inicio DESC, ai.ordem ASC',
                ['cliente_id' => $clienteId]
            );
        }

        return $this->fetchAll(
            'SELECT a.id, a.data, a.hora_inicio, a.hora_fim, a.valor, a.observacoes, a.status_id, pr.nome AS procedimento_nome, pf.nome AS profissional_nome, sa.nome AS status_nome FROM agendamentos a LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id LEFT JOIN profissionais pf ON pf.id = a.profissional_id LEFT JOIN status_agendamento sa ON sa.id = a.status_id WHERE a.cliente_id = :cliente_id ORDER BY a.data DESC, a.hora_inicio DESC',
            ['cliente_id' => $clienteId]
        );
    }

    public function getResumo(int $clienteId): array
    {
        $historico = $this->getHistorico($clienteId);
        $canceladoId = $this->statusIdPorNome('Cancelado');
        $totalAtendimentos = count($historico);
        $totalGasto = 0;
        $ultimoAtendimento = null;
        $proximoAgendamento = null;

        foreach ($historico as $item) {
            $totalGasto += (float)($item['valor'] ?? 0);
            if ($ultimoAtendimento === null) {
                $ultimoAtendimento = $item;
            }
        }

        foreach ($historico as $item) {
            if (($canceladoId === null || (int)($item['status_id'] ?? 0) !== $canceladoId) && ($item['data'] ?? '') >= date('Y-m-d')) {
                $proximoAgendamento = $item;
                break;
            }
        }

        return [
            'total_atendimentos' => $totalAtendimentos,
            'total_gasto' => $totalGasto,
            'ultimo_atendimento' => $ultimoAtendimento,
            'proximo_agendamento' => $proximoAgendamento,
        ];
    }

    private function statusIdPorNome(string $nome): ?int
    {
        $status = $this->fetchOne('SELECT id FROM status_agendamento WHERE nome = :nome LIMIT 1', ['nome' => $nome]);
        return $status ? (int)$status['id'] : null;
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

    private function findDuplicadoPorContato(string $telefone, string $whatsapp, int $ignorarId = 0): ?array
    {
        $contatos = array_filter([
            $this->somenteDigitos($telefone),
            $this->somenteDigitos($whatsapp),
        ]);

        if (empty($contatos)) {
            return null;
        }

        $clientes = $this->fetchAll(
            'SELECT id, nome, telefone, whatsapp FROM clientes WHERE id <> :id',
            ['id' => max(0, $ignorarId)]
        );

        foreach ($clientes as $cliente) {
            $existentes = array_filter([
                $this->somenteDigitos($cliente['telefone'] ?? ''),
                $this->somenteDigitos($cliente['whatsapp'] ?? ''),
            ]);

            if (array_intersect($contatos, $existentes)) {
                return $cliente;
            }
        }

        return null;
    }

    private function normalizarTexto($valor): string
    {
        return preg_replace('/\s+/', ' ', trim((string)$valor));
    }

    private function normalizarContato($valor): string
    {
        return preg_replace('/\s+/', ' ', trim((string)$valor));
    }

    private function normalizarInstagram($valor): string
    {
        $instagram = trim((string)$valor);
        $instagram = ltrim($instagram, '@');
        return trim($instagram);
    }

    private function normalizarAniversario($valor): ?string
    {
        $aniversario = trim((string)$valor);
        if ($aniversario === '') {
            return null;
        }

        $data = DateTimeImmutable::createFromFormat('Y-m-d', $aniversario);
        if (!$data || $data->format('Y-m-d') !== $aniversario) {
            return null;
        }

        return $aniversario;
    }

    private function somenteDigitos($valor): string
    {
        return preg_replace('/\D+/', '', (string)$valor);
    }
}
