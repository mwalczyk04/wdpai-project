<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

use App\Database;
use App\Repository\CardProgressRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Service\DailyMaintenanceService;
use App\Service\MailService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$forceReminders = in_array('--force', $argv ?? [], true);

try {
    $connection = (new Database())->connect();
    $service = new DailyMaintenanceService(
        new LoginAttemptRepository($connection),
        new CardProgressRepository($connection),
        new UserRepository($connection),
        new MailService(),
    );

    $summary = $service->run($forceReminders);

    printf(
        "[%s] daily-cron ok date=%s force=%s deleted_login_attempts=%d reminders_sent=%d reminders_failed=%d%s",
        (new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')))->format(DATE_ATOM),
        $summary['date'],
        $forceReminders ? 'true' : 'false',
        $summary['deletedLoginAttempts'],
        $summary['remindersSent'],
        $summary['remindersFailed'],
        PHP_EOL,
    );
    exit(0);
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        sprintf(
            "[%s] daily-cron error: %s%s",
            (new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')))->format(DATE_ATOM),
            $exception->getMessage(),
            PHP_EOL,
        ),
    );
    exit(1);
}
