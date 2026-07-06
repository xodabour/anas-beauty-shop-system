<?php
require_once __DIR__ . '/BaseModel.php';

class Configuracao extends BaseModel
{
    public function findPrimeira(): ?array
    {
        return $this->fetchOne('SELECT * FROM configuracoes ORDER BY id ASC LIMIT 1');
    }

    public function atualizarLogo(int $id, string $caminho): void
    {
        $this->atualizarArquivo($id, 'logo', $caminho);
    }

    public function atualizarArquivo(int $id, string $campo, string $caminho): void
    {
        $camposPermitidos = ['logo', 'favicon', 'logo_horizontal', 'logo_quadrada'];
        if (!in_array($campo, $camposPermitidos, true)) {
            throw new InvalidArgumentException('Campo de arquivo invalido.');
        }

        $this->execute('UPDATE configuracoes SET ' . $campo . ' = :caminho WHERE id = :id', [
            'caminho' => $caminho,
            'id' => $id,
        ]);
    }

    public function atualizarGeral(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE configuracoes SET nome_salao = :nome_salao, telefone = :telefone, whatsapp = :whatsapp, email = :email, site = :site, endereco = :endereco, cidade = :cidade, estado = :estado, cep = :cep, cnpj = :cnpj, instagram = :instagram, facebook = :facebook, cor_primaria = :cor_primaria, cor_secundaria = :cor_secundaria, cor_destaque = :cor_destaque WHERE id = :id',
            [
                'id' => $id,
                'nome_salao' => $dados['nome_salao'] ?? '',
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'email' => $dados['email'] ?? '',
                'site' => $dados['site'] ?? '',
                'endereco' => $dados['endereco'] ?? '',
                'cidade' => $dados['cidade'] ?? '',
                'estado' => $dados['estado'] ?? '',
                'cep' => $dados['cep'] ?? '',
                'cnpj' => $dados['cnpj'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'facebook' => $dados['facebook'] ?? '',
                'cor_primaria' => $dados['cor_primaria'] ?? '#EC4899',
                'cor_secundaria' => $dados['cor_secundaria'] ?? '#F5C2D3',
                'cor_destaque' => $dados['cor_destaque'] ?? '#F59E0B',
            ]
        );
    }

    public function atualizarRegras(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE configuracoes SET tempo_minimo_atendimentos = :tempo_minimo_atendimentos, tempo_limpeza = :tempo_limpeza, antecedencia_minima_horas = :antecedencia_minima_horas, antecedencia_maxima_dias = :antecedencia_maxima_dias, permitir_encaixe = :permitir_encaixe, permitir_sobrepostos = :permitir_sobrepostos, intervalo_padrao = :intervalo_padrao, duracao_padrao = :duracao_padrao WHERE id = :id',
            [
                'id' => $id,
                'tempo_minimo_atendimentos' => max(0, (int)($dados['tempo_minimo_atendimentos'] ?? 0)),
                'tempo_limpeza' => max(0, (int)($dados['tempo_limpeza'] ?? 0)),
                'antecedencia_minima_horas' => max(0, (int)($dados['antecedencia_minima_horas'] ?? 0)),
                'antecedencia_maxima_dias' => max(1, (int)($dados['antecedencia_maxima_dias'] ?? 90)),
                'permitir_encaixe' => !empty($dados['permitir_encaixe']) ? 1 : 0,
                'permitir_sobrepostos' => !empty($dados['permitir_sobrepostos']) ? 1 : 0,
                'intervalo_padrao' => max(5, (int)($dados['intervalo_padrao'] ?? 30)),
                'duracao_padrao' => max(5, (int)($dados['duracao_padrao'] ?? 60)),
            ]
        );
    }
}
