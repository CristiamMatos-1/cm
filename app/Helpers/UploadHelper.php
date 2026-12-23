<?php
namespace app\Helpers;

use Exception;

class UploadHelper {
    
    private static $allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
    private static $allowedVideoTypes = ['video/mp4', 'video/webm'];
    private static $allowedDocTypes = ['application/pdf', 'text/xml', 'application/xml'];

    // A extensão salva é sempre derivada do MIME real, nunca do nome enviado pelo usuário.
    private static $extensionByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'application/pdf' => 'pdf',
        'text/xml' => 'xml',
        'application/xml' => 'xml',
    ];
    private static $maxSize = 20 * 1024 * 1024; // 20 MB

    /**
     * Processa upload de arquivo único (ex: PDF ou XML da Nota Fiscal)
     */
    public static function processInvoiceUpload($file) {
        $uploadDir = __DIR__ . '/../../uploads/invoices/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
            return ['error' => "Erro no upload do arquivo."];
        }

        if ($file['size'] <= 0 || $file['size'] > self::$maxSize) {
            return ['error' => "Arquivo excede o limite de 20MB."];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, self::$allowedDocTypes, true)) {
            return ['error' => "Apenas arquivos PDF ou XML são permitidos."];
        }

        $safeName = 'nf_' . bin2hex(random_bytes(12)) . '.' . self::$extensionByMime[$mimeType];
        $destination = $uploadDir . $safeName;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            @chmod($destination, 0644);
            return ['success' => 'uploads/invoices/' . $safeName];
        }

        return ['error' => "Falha ao salvar o arquivo no servidor."];
    }

    /**
     * Processa o upload múltiplo de arquivos de mídia (imagens e vídeos)
     * Retorna array de arquivos salvos com sucesso e mensagens de erro.
     */
    public static function processTicketMedia($files) {
        $uploadDir = __DIR__ . '/../../uploads/tickets/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $savedFiles = [];
        $errors = [];

        // Normaliza o array de arquivos do $_FILES (quando é múltiplo)
        $fileArray = self::reArrayFiles($files);

        foreach ($fileArray as $file) {
            $safeOriginalName = Security::esc(basename((string)($file['name'] ?? 'arquivo')));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                    $errors[] = "Erro no upload do arquivo " . $safeOriginalName;
                }
                continue;
            }

            if (!is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
                $errors[] = "Arquivo inválido: " . $safeOriginalName;
                continue;
            }

            // Valida tamanho
            if ($file['size'] <= 0 || $file['size'] > self::$maxSize) {
                $errors[] = "Arquivo " . $safeOriginalName . " excede o limite de 20MB.";
                continue;
            }

            // Valida Mime Type real
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $isImage = in_array($mimeType, self::$allowedImageTypes, true);
            $isVideo = in_array($mimeType, self::$allowedVideoTypes, true);

            if (!$isImage && !$isVideo) {
                $errors[] = "Arquivo " . $safeOriginalName . " possui formato não suportado.";
                continue;
            }

            if ($isImage && @getimagesize($file['tmp_name']) === false) {
                $errors[] = "Arquivo " . $safeOriginalName . " não é uma imagem válida.";
                continue;
            }

            // Gera nome seguro
            $safeName = 'media_' . bin2hex(random_bytes(12)) . '.' . self::$extensionByMime[$mimeType];
            $destination = $uploadDir . $safeName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                @chmod($destination, 0644);
                $savedFiles[] = [
                    'url' => 'uploads/tickets/' . $safeName,
                    'tipo' => $isImage ? 'imagem' : 'video'
                ];
            } else {
                $errors[] = "Falha ao salvar o arquivo " . $safeOriginalName;
            }
        }

        return ['success' => $savedFiles, 'errors' => $errors];
    }

    /**
     * Helper para reorganizar o array do $_FILES quando multiple="multiple"
     */
    private static function reArrayFiles($file_post) {
        $file_ary = [];
        $file_count = count($file_post['name']);
        $file_keys = array_keys($file_post);

        for ($i = 0; $i < $file_count; $i++) {
            foreach ($file_keys as $key) {
                $file_ary[$i][$key] = $file_post[$key][$i];
            }
        }

        return $file_ary;
    }
}
