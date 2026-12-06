<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Service d'upload sécurisé : validation MIME réelle, nom aléatoire, anti-path-traversal.
 */
class FileUploader
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function upload(UploadedFile $file, string $targetDirectory): string
    {
        $mimeType = $file->getMimeType();
        if ($mimeType === null || !array_key_exists($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new \InvalidArgumentException('Format de fichier non autorisé. Formats acceptés : JPG, PNG, WEBP.');
        }

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        try {
            $file->move($targetDirectory, $fileName);
        } catch (FileException $e) {
            throw new \RuntimeException('Erreur lors de l\'enregistrement du fichier uploadé.', 0, $e);
        }

        return $fileName;
    }

    public function remove(?string $fileName, string $targetDirectory): void
    {
        if ($fileName === null || $fileName === '') {
            return;
        }

        // basename() empêche toute tentative de Path Traversal (../)
        $safeName = basename($fileName);
        $fullPath = rtrim($targetDirectory, '/\\') . DIRECTORY_SEPARATOR . $safeName;

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
