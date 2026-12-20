<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ValidationException;
use finfo;
use RuntimeException;

/**
 * Validates, stores, and deletes optional deck cover images safely.
 */
final class CoverUploadService
{
    public const int MAX_FILE_SIZE = 2 * 1024 * 1024;
    private const int MAX_IMAGE_DIMENSION = 8000;
    private const string PUBLIC_PREFIX = '/uploads/covers/';

    /** @var array<string, string> */
    private const array ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private readonly string $storageDirectory;

    public function __construct(?string $storageDirectory = null)
    {
        $this->storageDirectory = $storageDirectory ?? dirname(__DIR__, 2) . '/public/uploads/covers';
    }

    /**
     * Validates an uploaded image file and moves it into the covers directory.
     *
     * @param array<string, mixed>|null $file
     */
    public function handleUpload(?array $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($error)) {
            throw new ValidationException(['Nieprawidłowe dane przesłanego pliku okładki.']);
        }

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException(['Okładka może mieć maksymalnie 2 MB.']);
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidationException(['Nie udało się przesłać pliku okładki. Spróbuj ponownie.']);
        }

        $tmpName = $file['tmp_name'] ?? '';
        if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new ValidationException(['Nieprawidłowy plik tymczasowy okładki.']);
        }

        $reportedSize = $file['size'] ?? null;
        $actualSize = @filesize($tmpName);
        if (
            !is_int($actualSize)
            || $actualSize <= 0
            || $actualSize > self::MAX_FILE_SIZE
            || (is_int($reportedSize) && $reportedSize > self::MAX_FILE_SIZE)
        ) {
            throw new ValidationException(['Okładka może mieć maksymalnie 2 MB.']);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpName);
        if (!is_string($detectedMime) || !array_key_exists($detectedMime, self::ALLOWED_MIME_TYPES)) {
            throw new ValidationException(['Dozwolone formaty okładki to PNG, JPG i WebP.']);
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false) {
            throw new ValidationException(['Przesłany plik nie jest poprawnym obrazem.']);
        }

        [$width, $height] = $imageInfo;
        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_IMAGE_DIMENSION
            || $height > self::MAX_IMAGE_DIMENSION
        ) {
            throw new ValidationException(['Wymiary obrazu okładki są nieprawidłowe.']);
        }

        $extension = self::ALLOWED_MIME_TYPES[$detectedMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

        if (!is_dir($this->storageDirectory) && !@mkdir($this->storageDirectory, 0755, true) && !is_dir($this->storageDirectory)) {
            throw new RuntimeException('Nie udało się utworzyć katalogu na okładki talii.');
        }

        $targetPath = $this->storageDirectory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpName, $targetPath)) {
            throw new RuntimeException('Nie udało się zapisać pliku okładki na dysku.');
        }

        @chmod($targetPath, 0644);

        return self::PUBLIC_PREFIX . $filename;
    }

    public function delete(?string $coverPath): void
    {
        if ($coverPath === null || preg_match('#^/uploads/covers/[a-f0-9]{32}\.(jpg|png|webp)$#', $coverPath) !== 1) {
            return;
        }

        $filePath = $this->storageDirectory . DIRECTORY_SEPARATOR . basename($coverPath);
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }
}
