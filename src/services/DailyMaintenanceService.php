<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CardProgressRepositoryInterface;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Coordinates daily scheduled cleanup and SRS due-card email reminders.
 */
final class DailyMaintenanceService
{
    public function __construct(
        private LoginAttemptRepositoryInterface $loginAttemptRepository,
        private CardProgressRepositoryInterface $cardProgressRepository,
        private UserRepositoryInterface $userRepository,
        private MailService $mailService,
        private string $timezone = 'Europe/Warsaw',
    ) {
    }

    /**
     * @return array{deletedLoginAttempts: int, remindersSent: int, remindersFailed: int, date: string}
     */
    public function run(bool $forceReminders = false, int $loginAttemptMaxAgeSeconds = 86400): array
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone($this->timezone)))->format('Y-m-d');
        $deletedLoginAttempts = $this->loginAttemptRepository->deleteOlderThan($loginAttemptMaxAgeSeconds);
        $recipients = $this->cardProgressRepository->findUsersWithDueCards($today, $forceReminders);

        $remindersSent = 0;
        $remindersFailed = 0;

        foreach ($recipients as $recipient) {
            try {
                $this->mailService->sendDailyReminderEmail(
                    $recipient['email'],
                    $recipient['name'],
                    $recipient['dueCount'],
                );
                $this->userRepository->markReminderSentOn($recipient['userId'], $today);
                $remindersSent += 1;
            } catch (RuntimeException $exception) {
                $remindersFailed += 1;
                error_log(sprintf(
                    'Daily SRS reminder error for user #%d: %s',
                    $recipient['userId'],
                    $exception->getMessage(),
                ));
            }
        }

        return [
            'deletedLoginAttempts' => $deletedLoginAttempts,
            'remindersSent' => $remindersSent,
            'remindersFailed' => $remindersFailed,
            'date' => $today,
        ];
    }
}
