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
        $this->execute('UPDATE configuracoes SET logo = :logo WHERE id = :id', [
            'logo' => $caminho,
            'id' => $id,
        ]);
    }

    public function atualizarGeral(int $id, array $dados): void
    {
        $this->execute(
            'UPDATE configuracoes SET nome_salao = :nome_salao, telefone = :telefone, whatsapp = :whatsapp, email = :email, endereco = :endereco, cidade = :cidade, estado = :estado, cep = :cep, instagram = :instagram, facebook = :facebook, cor_primaria = :cor_primaria, cor_secundaria = :cor_secundaria WHERE id = :id',
            [
                'id' => $id,
                'nome_salao' => $dados['nome_salao'] ?? '',
                'telefone' => $dados['telefone'] ?? '',
                'whatsapp' => $dados['whatsapp'] ?? '',
                'email' => $dados['email'] ?? '',
                'endereco' => $dados['endereco'] ?? '',
                'cidade' => $dados['cidade'] ?? '',
                'estado' => $dados['estado'] ?? '',
                'cep' => $dados['cep'] ?? '',
                'instagram' => $dados['instagram'] ?? '',
                'facebook' => $dados['facebook'] ?? '',
                'cor_primaria' => $dados['cor_primaria'] ?? '#EC4899',
                'cor_secundaria' => $dados['cor_secundaria'] ?? '#F5C2D3',
            ]
        );
    }
}
