<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Persistence contract for tracking failed authentication attempts.
 */
interface LoginAttemptRepositoryInterface
{
    /**
     * @return array{count: int, retryAfterSeconds: int}
     */
    public function countRecentFailures(string $email, string $ipAddress, int $windowSeconds): array;

    /**
     * @return array{count: int, retryAfterSeconds: int}
     */
    public function countRecentFailuresByIp(string $ipAddress, int $windowSeconds): array;

    public function recordFailure(string $email, string $ipAddress): void;

    public function clearFailures(string $email, string $ipAddress): void;

    public function deleteOlderThan(int $maxAgeSeconds): int;
}
