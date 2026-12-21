<?php

declare(strict_types=1);

namespace Tests;

use App\Exception\ValidationException;
use App\Service\CoverUploadService;

final class CoverUploadServiceTest extends TestCase
{
    private string $tempDir;
    private CoverUploadService $service;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vocabhub_cover_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);
        $this->service = new CoverUploadService($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->tempDir)) {
            return;
        }

        $items = glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [];
        foreach ($items as $item) {
            if (is_file($item)) {
                @unlink($item);
            }
        }
        @rmdir($this->tempDir);
    }

    public function testNullAndNoFileReturnNull(): void
    {
        $this->assertNull($this->service->handleUpload(null));
        $this->assertNull($this->service->handleUpload(['error' => UPLOAD_ERR_NO_FILE]));
    }

    public function testOversizedUploadErrorThrowsValidationException(): void
    {
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->service->handleUpload(['error' => UPLOAD_ERR_INI_SIZE]),
        );
    }

    public function testNonUploadedTempFileIsRejected(): void
    {
        $fakeFile = $this->tempDir . DIRECTORY_SEPARATOR . 'fake.php';
        file_put_contents($fakeFile, '<?php echo 1;');

        $this->assertThrows(
            ValidationException::class,
            fn () => $this->service->handleUpload([
                'error' => UPLOAD_ERR_OK,
                'tmp_name' => $fakeFile,
                'size' => filesize($fakeFile),
            ]),
        );
    }

    public function testDeleteRemovesValidCoverAndIgnoresTraversalPaths(): void
    {
        $validName = str_repeat('a', 32) . '.png';
        $validPath = $this->tempDir . DIRECTORY_SEPARATOR . $validName;
        $keepFile = $this->tempDir . DIRECTORY_SEPARATOR . 'keep.txt';

        file_put_contents($validPath, 'png-bytes');
        file_put_contents($keepFile, 'keep');

        $this->service->delete('/uploads/covers/../../keep.txt');
        $this->service->delete('/uploads/covers/keep.txt');
        $this->assertTrue(is_file($keepFile), 'Non-cover or traversal path must not be deleted.');

        $this->service->delete('/uploads/covers/' . $validName);
        $this->assertFalse(is_file($validPath), 'Valid cover file should be deleted.');
    }
}
