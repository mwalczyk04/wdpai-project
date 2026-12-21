<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/TestRunner.php';

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_writable($savePath)) {
        session_save_path(sys_get_temp_dir());
    }
    session_start();
}

$testFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($testFiles);

foreach ($testFiles as $file) {
    require_once $file;
}

$testCases = [
    new Tests\SrsServiceTest(),
    new Tests\ValueObjectsTest(),
    new Tests\CsrfAndTranslationTest(),
    new Tests\AuthServiceTest(),
    new Tests\CoverUploadServiceTest(),
    new Tests\MailServiceTest(),
];

$exitCode = (new Tests\TestRunner())->run($testCases);
exit($exitCode);
