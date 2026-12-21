<?php

declare(strict_types=1);

namespace Tests;

use App\Service\MailService;
use RuntimeException;

final class MailServiceTest extends TestCase
{
    public function testRejectsInvalidRecipientEmail(): void
    {
        $mailer = new MailService('127.0.0.1', 1, 'noreply@vocabhub.local', 'VocabHub');

        $this->assertThrows(
            RuntimeException::class,
            static fn () => $mailer->sendWelcomeEmail('not-an-email', 'Jan'),
        );
    }

    public function testRejectsHeaderInjectionInRecipient(): void
    {
        $mailer = new MailService('127.0.0.1', 1, 'noreply@vocabhub.local', 'VocabHub');

        $this->assertThrows(
            RuntimeException::class,
            static fn () => $mailer->sendWelcomeEmail("user@example.com\r\nBcc: evil@example.com", 'Jan'),
        );
    }

    public function testRejectsInvalidSenderEmail(): void
    {
        $mailer = new MailService('127.0.0.1', 1, "bad@example.com\r\nInjected: 1", 'VocabHub');

        $this->assertThrows(
            RuntimeException::class,
            static fn () => $mailer->sendWelcomeEmail('user@example.com', 'Jan'),
        );
    }

    public function testThrowsOnUnreachableSmtpServer(): void
    {
        $mailer = new MailService('127.0.0.1', 1, 'noreply@vocabhub.local', 'VocabHub');

        $this->assertThrows(
            RuntimeException::class,
            static fn () => $mailer->sendWelcomeEmail('user@example.com', 'Jan'),
        );
    }
}
