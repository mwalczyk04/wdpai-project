<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

/**
 * PostgreSQL PDO repository tracking failed login attempts for rate limiting and audit.
 */
final class LoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * @return array{count: int, retryAfterSeconds: int}
     */
    public function countRecentFailures(string $email, string $ipAddress, int $windowSeconds): array
    {
        $cutoff = (new DateTimeImmutable())->modify('-' . $windowSeconds . ' seconds');

        $statement = $this->database->prepare(
            'SELECT COUNT(*)::int AS attempt_count,
                    MIN(attempted_at) AS oldest_attempt
             FROM login_attempts
             WHERE LOWER(email) = LOWER(:email)
               AND ip_address = :ip_address
               AND attempted_at >= :cutoff'
        );
        $statement->execute([
            'email' => $email,
            'ip_address' => $ipAddress,
            'cutoff' => $cutoff->format(DATE_ATOM),
        ]);

        return $this->buildWindowSummary($statement->fetch(), $windowSeconds);
    }

    /**
     * @return array{count: int, retryAfterSeconds: int}
     */
    public function countRecentFailuresByIp(string $ipAddress, int $windowSeconds): array
    {
        $cutoff = (new DateTimeImmutable())->modify('-' . $windowSeconds . ' seconds');

        $statement = $this->database->prepare(
            'SELECT COUNT(*)::int AS attempt_count,
                    MIN(attempted_at) AS oldest_attempt
             FROM login_attempts
             WHERE ip_address = :ip_address
               AND attempted_at >= :cutoff'
        );
        $statement->execute([
            'ip_address' => $ipAddress,
            'cutoff' => $cutoff->format(DATE_ATOM),
        ]);

        return $this->buildWindowSummary($statement->fetch(), $windowSeconds);
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO login_attempts (email, ip_address)
             VALUES (:email, :ip_address)'
        );
        $statement->execute([
            'email' => mb_substr($email, 0, 255),
            'ip_address' => mb_substr($ipAddress, 0, 45),
        ]);
    }

    public function clearFailures(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM login_attempts
             WHERE LOWER(email) = LOWER(:email)
               AND ip_address = :ip_address'
        );
        $statement->execute([
            'email' => $email,
            'ip_address' => $ipAddress,
        ]);
    }

    public function deleteOlderThan(int $maxAgeSeconds): int
    {
        $cutoff = (new DateTimeImmutable())->modify('-' . max(1, $maxAgeSeconds) . ' seconds');

        $statement = $this->database->prepare(
            'DELETE FROM login_attempts
             WHERE attempted_at < :cutoff'
        );
        $statement->execute([
            'cutoff' => $cutoff->format(DATE_ATOM),
        ]);

        return $statement->rowCount();
    }

    /**
     * @param array<string, mixed>|false $row
     * @return array{count: int, retryAfterSeconds: int}
     */
    private function buildWindowSummary(array|false $row, int $windowSeconds): array
    {
        if ($row === false) {
            return ['count' => 0, 'retryAfterSeconds' => 0];
        }

        $count = (int) ($row['attempt_count'] ?? 0);
        if ($count === 0 || empty($row['oldest_attempt'])) {
            return ['count' => 0, 'retryAfterSeconds' => 0];
        }

        $oldest = new DateTimeImmutable((string) $row['oldest_attempt']);
        $retryAfter = max(1, ($oldest->getTimestamp() + $windowSeconds) - time());

        return [
            'count' => $count,
            'retryAfterSeconds' => $retryAfter,
        ];
    }
}
