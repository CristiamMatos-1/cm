<?php
declare(strict_types=1);

namespace Config;

use RuntimeException;

/**
 * Gerenciador seguro de uploads e entrega autenticada em /storage/uploads (fora da web direta).
 */
final class StorageGuard
{
    public const ALLOWED_IMAGES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public const ALLOWED_DOCS = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'text/plain'      => 'txt',
    ];

    private const MAX_BYTES = 15 * 1024 * 1024; // 15 MB

    /**
     * Valida extensão, MIME real (finfo), getimagesize (se imagem), tamanho e renomeia criptograficamente.
     *
     * @return array{ok:bool, error?:string, relative_path?:string, original_name?:string, mime_type?:string, size?:int}
     */
    public static function storeUploadedFile(
        array $file,
        string $subDir,
        array $allowedMimes,
        int $maxBytes = self::MAX_BYTES
    ): array {
        $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Falha no envio do arquivo (código ' . $errorCode . ').'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Arquivo de upload inválido.'];
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "O arquivo excede o tamanho máximo permitido ({$maxMb} MB)."];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!isset($allowedMimes[$realMime])) {
            return ['ok' => false, 'error' => 'Tipo de arquivo não permitido (' . ($realMime ?: 'desconhecido') . ').'];
        }

        // Validação extra de extensão declarada (bloqueia dupla extensão perigosa)
        $origName = basename((string)($file['name'] ?? 'arquivo'));
        $origName = preg_replace('/[^\p{L}\p{N}._\-\s]/u', '_', $origName) ?: 'arquivo';
        if (preg_match('/\.(php[0-9]?|phtml|phar|exe|sh|bat|js|html|htm|svg)$/i', $origName)) {
            return ['ok' => false, 'error' => 'Extensão de arquivo bloqueada por segurança.'];
        }

        // Se for imagem, confirma cabeçalho de imagem válido
        if (strpos($realMime, 'image/') === 0 && @getimagesize($tmpPath) === false) {
            return ['ok' => false, 'error' => 'O arquivo enviado não é uma imagem válida.'];
        }

        $safeSubDir = trim(preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subDir), '/');
        if ($safeSubDir === '' || strpos($safeSubDir, '..') !== false) {
            throw new RuntimeException('Diretório de destino inválido.');
        }

        $targetDir = STORAGE_PATH . '/uploads/' . $safeSubDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Não foi possível preparar a pasta de armazenamento.'];
        }

        $ext = $allowedMimes[$realMime];
        $newFilename = date('Ymd_His') . '_' . bin2hex(random_bytes(12)) . '.' . $ext;
        $destination = $targetDir . '/' . $newFilename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'error' => 'Falha ao mover o arquivo para o armazenamento seguro.'];
        }

        @chmod($destination, 0640);

        return [
            'ok'            => true,
            'relative_path' => $safeSubDir . '/' . $newFilename,
            'original_name' => substr($origName, 0, 200),
            'mime_type'     => $realMime,
            'size'          => $size,
        ];
    }

    /**
     * Envia um arquivo armazenado em /storage/uploads com cabeçalhos seguros.
     */
    public static function streamFile(string $relativePath, string $downloadName, bool $inline = true): void
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || strpos($clean, '..') !== false) {
            http_response_code(404);
            exit('Arquivo não encontrado.');
        }

        $baseReal = realpath(STORAGE_PATH . '/uploads');
        $fullReal = realpath(STORAGE_PATH . '/uploads/' . $clean);

        if ($baseReal === false || $fullReal === false || strpos($fullReal, $baseReal . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullReal)) {
            http_response_code(404);
            exit('Arquivo não encontrado.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $fullReal) : 'application/octet-stream';
        if ($finfo) {
            finfo_close($finfo);
        }

        $safeName = preg_replace('/[^A-Za-z0-9._\-]/', '_', basename($downloadName)) ?: 'arquivo';
        $disposition = $inline && (strpos($mime, 'image/') === 0 || $mime === 'application/pdf') ? 'inline' : 'attachment';

        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullReal));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');

        readfile($fullReal);
        exit;
    }
}
