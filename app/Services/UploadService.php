<?php
require_once __DIR__ . '/../Models/BaseModel.php';

class UploadService extends BaseModel
{
    private array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private int $maxSizeBytes = 5 * 1024 * 1024;

    public function salvarArquivo(array $file, string $tipo, string $entidade, int $entidadeId, int $criadoPor): array
    {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Arquivo inválido para upload.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erro no upload do arquivo.');
        }

        if ($file['size'] > $this->maxSizeBytes) {
            throw new RuntimeException('O arquivo excede o limite de 5MB.');
        }

        $mimeType = $this->obterMimeType($file['tmp_name']);
        if (!array_key_exists($mimeType, $this->allowedMimes)) {
            throw new RuntimeException('Tipo de arquivo não permitido.');
        }

        $extensao = $this->allowedMimes[$mimeType];
        $nomeUnico = bin2hex(random_bytes(8)) . '.' . $extensao;
        $diretorio = $this->diretorioPorTipo($tipo);
        $caminhoRelativo = 'storage/uploads/' . $diretorio . '/' . $nomeUnico;
        $caminhoAbsoluto = dirname(__DIR__, 2) . '/' . $caminhoRelativo;

        if (!is_dir(dirname($caminhoAbsoluto))) {
            mkdir(dirname($caminhoAbsoluto), 0777, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $caminhoAbsoluto)) {
            throw new RuntimeException('Não foi possível salvar o arquivo no servidor.');
        }

        $id = $this->execute(
            'INSERT INTO arquivos (tipo, entidade, entidade_id, nome_original, nome_arquivo, caminho, mime_type, tamanho, criado_por) VALUES (:tipo, :entidade, :entidade_id, :nome_original, :nome_arquivo, :caminho, :mime_type, :tamanho, :criado_por)',
            [
                'tipo' => $tipo,
                'entidade' => $entidade,
                'entidade_id' => $entidadeId,
                'nome_original' => $file['name'],
                'nome_arquivo' => $nomeUnico,
                'caminho' => $caminhoRelativo,
                'mime_type' => $mimeType,
                'tamanho' => $file['size'],
                'criado_por' => $criadoPor,
            ]
        );

        return $this->fetchOne('SELECT * FROM arquivos WHERE id = :id LIMIT 1', ['id' => (int)$this->pdo->lastInsertId()]);
    }

    public function listarPorEntidade(string $entidade, int $entidadeId): array
    {
        return $this->fetchAll('SELECT * FROM arquivos WHERE entidade = :entidade AND entidade_id = :entidade_id ORDER BY criado_em DESC', [
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
        ]);
    }

    public function findPorEntidade(string $entidade, int $entidadeId, int $id): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM arquivos WHERE id = :id AND entidade = :entidade AND entidade_id = :entidade_id LIMIT 1',
            [
                'id' => $id,
                'entidade' => $entidade,
                'entidade_id' => $entidadeId,
            ]
        );
    }

    public function removerArquivo(int $id, int $usuarioId): bool
    {
        $arquivo = $this->fetchOne('SELECT * FROM arquivos WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$arquivo) {
            return false;
        }

        $uploadRoot = realpath(dirname(__DIR__, 2) . '/storage/uploads');
        $caminhoAbsoluto = realpath(dirname(__DIR__, 2) . '/' . ltrim($arquivo['caminho'], '/'));

        if ($uploadRoot && $caminhoAbsoluto && substr($caminhoAbsoluto, 0, strlen($uploadRoot)) === $uploadRoot && is_file($caminhoAbsoluto)) {
            unlink($caminhoAbsoluto);
        }

        $this->execute('DELETE FROM arquivos WHERE id = :id', ['id' => $id]);
        return true;
    }

    private function diretorioPorTipo(string $tipo): string
    {
        return match ($tipo) {
            'logo' => 'logos',
            'cliente' => 'clientes',
            'procedimento' => 'procedimentos',
            default => 'anexos',
        };
    }

    private function obterMimeType(string $caminho): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $caminho);
        finfo_close($finfo);

        return is_string($mimeType) ? $mimeType : '';
    }
}
