<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Exception\ValidationException;

/**
 * Immutable value object encapsulating validated flashcard text fields.
 */
final readonly class CardContent
{
    public string $front;
    public string $back;
    public ?string $example;

    public function __construct(
        string $front,
        string $back,
        ?string $example = null,
    ) {
        $trimmedFront = trim($front);
        $trimmedBack = trim($back);
        $trimmedExample = $example !== null ? trim($example) : '';
        $normalizedExample = $trimmedExample === '' ? null : $trimmedExample;

        $errors = [];

        if ($trimmedFront === '') {
            $errors[] = 'Pojęcie (przód fiszki) jest wymagane.';
        } elseif (mb_strlen($trimmedFront) > 200) {
            $errors[] = 'Pojęcie może mieć maksymalnie 200 znaków.';
        }

        if ($trimmedBack === '') {
            $errors[] = 'Tłumaczenie (tył fiszki) jest wymagane.';
        } elseif (mb_strlen($trimmedBack) > 200) {
            $errors[] = 'Tłumaczenie może mieć maksymalnie 200 znaków.';
        }

        if ($normalizedExample !== null && mb_strlen($normalizedExample) > 1000) {
            $errors[] = 'Przykład może mieć maksymalnie 1000 znaków.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $this->front = $trimmedFront;
        $this->back = $trimmedBack;
        $this->example = $normalizedExample;
    }

    public function equals(self $other): bool
    {
        return $this->front === $other->front
            && $this->back === $other->back
            && $this->example === $other->example;
    }
}
