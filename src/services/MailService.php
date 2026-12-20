<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

require_once dirname(__DIR__, 2) . '/config.php';

/**
 * Pure-PHP SMTP client sending transactional emails via local Mailpit.
 */
final class MailService
{
    private readonly string $host;
    private readonly int $port;
    private readonly string $from;
    private readonly string $fromName;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $from = null,
        ?string $fromName = null,
    ) {
        $this->host = $host ?? MAIL_HOST;
        $this->port = $port ?? MAIL_PORT;
        $this->from = $from ?? MAIL_FROM;
        $this->fromName = $fromName ?? MAIL_FROM_NAME;
    }

    public function sendWelcomeEmail(string $to, string $fullName): void
    {
        $recipient = $this->validateRecipient($to);
        $safeName = $this->sanitizeName($fullName);

        $subject = 'Witaj w VocabHub!';
        $body = "Cześć {$safeName},\r\n\r\n"
            . "Twoje konto w VocabHub zostało utworzone.\r\n"
            . "Możesz teraz się zalogować, tworzyć własne talie i powtarzać słówka metodą SRS.\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . 'Zespół VocabHub';

        $this->send($recipient, $subject, $body);
    }

    public function sendDailyReminderEmail(string $to, string $fullName, int $dueCardsCount): void
    {
        $recipient = $this->validateRecipient($to);
        $safeName = $this->sanitizeName($fullName);
        $countLabel = self::formatCardsCount($dueCardsCount);

        $subject = 'VocabHub — masz fiszki do powtórki dzisiaj';
        $body = "Cześć {$safeName},\r\n\r\n"
            . "Masz {$countLabel} do powtórki w VocabHub.\r\n"
            . "Zaloguj się i poświęć chwilę na krótką sesję SRS.\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . 'Zespół VocabHub';

        $this->send($recipient, $subject, $body);
    }

    private function validateRecipient(string $to): string
    {
        $recipient = trim($to);
        if (
            filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || str_contains($recipient, "\r")
            || str_contains($recipient, "\n")
        ) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy.');
        }

        return $recipient;
    }

    private function sanitizeName(string $fullName): string
    {
        $safeName = trim(str_replace(["\r", "\n"], ' ', $fullName));

        return $safeName === '' ? 'Użytkowniku' : $safeName;
    }

    private static function formatCardsCount(int $count): string
    {
        $abs = abs($count);
        $lastTwo = $abs % 100;
        $lastOne = $abs % 10;

        if ($abs === 1) {
            $word = 'fiszka';
        } elseif ($lastOne >= 2 && $lastOne <= 4 && ($lastTwo < 12 || $lastTwo > 14)) {
            $word = 'fiszki';
        } else {
            $word = 'fiszek';
        }

        return "{$count} {$word}";
    }

    private function send(string $to, string $subject, string $body): void
    {
        if (
            filter_var($this->from, FILTER_VALIDATE_EMAIL) === false
            || str_contains($this->from, "\r")
            || str_contains($this->from, "\n")
        ) {
            throw new RuntimeException('Nieprawidłowy adres nadawcy.');
        }

        $errorCode = 0;
        $errorMessage = '';
        $socket = @fsockopen(
            $this->host,
            $this->port,
            $errorCode,
            $errorMessage,
            10,
        );

        if ($socket === false) {
            throw new RuntimeException(
                "Połączenie SMTP nie powiodło się: {$errorMessage} ({$errorCode})."
            );
        }

        stream_set_timeout($socket, 10);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, "EHLO vocabhub.local\r\n", [250]);
            $this->command($socket, "MAIL FROM:<{$this->from}>\r\n", [250]);
            $this->command($socket, "RCPT TO:<{$to}>\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);

            $encodedFromName = $this->encodeHeader($this->fromName);
            $encodedSubject = $this->encodeHeader($subject);
            $safeBody = preg_replace('/^\./m', '..', $body) ?? $body;

            $message = "From: {$encodedFromName} <{$this->from}>\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . 'Date: ' . gmdate('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n"
                . "\r\n"
                . $safeBody
                . "\r\n.\r\n";

            $this->command($socket, $message, [250]);
            $this->command($socket, "QUIT\r\n", [221]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function command($socket, string $command, array $expectedCodes): void
    {
        if (fwrite($socket, $command) === false) {
            throw new RuntimeException('Nie udało się wysłać polecenia SMTP.');
        }

        $this->expect($socket, $expectedCodes);
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function expect($socket, array $expectedCodes): void
    {
        $response = '';

        do {
            $line = fgets($socket, 512);
            if ($line === false) {
                throw new RuntimeException('Serwer SMTP przerwał połączenie.');
            }

            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($line, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException(
                'Serwer SMTP odrzucił polecenie: ' . trim($response)
            );
        }
    }

    private function encodeHeader(string $value): string
    {
        $sanitized = str_replace(["\r", "\n"], ' ', $value);

        return '=?UTF-8?B?' . base64_encode($sanitized) . '?=';
    }
}
