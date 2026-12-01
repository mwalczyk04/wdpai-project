<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Carries domain validation error messages from value objects or services.
 */
final class ValidationException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(
        private array $errors,
        string $message = 'Dane wejściowe są nieprawidłowe.',
    ) {
        parent::__construct($message);
    }

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
