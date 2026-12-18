<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Thrown when a client exceeds allowed authentication rate limits.
 */
final class TooManyRequestsException extends RuntimeException
{
    public function __construct(
        string $message,
        private int $retryAfterSeconds,
    ) {
        parent::__construct($message);
    }

    public function getRetryAfterSeconds(): int
    {
        return $this->retryAfterSeconds;
    }
}
