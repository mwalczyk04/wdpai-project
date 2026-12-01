<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Exception\ValidationException;
use App\Model\Deck;

/**
 * Immutable value object encapsulating validated deck metadata.
 */
final readonly class DeckMetadata
{
    public string $title;
    public ?string $description;
    public string $language;
    public string $cefrLevel;
    public string $status;

    public function __construct(
        string $title,
        ?string $description,
        string $language,
        string $cefrLevel,
        string $status,
    ) {
        $trimmedTitle = trim($title);
        $trimmedDescription = $description !== null ? trim($description) : '';
        $normalizedDescription = $trimmedDescription === '' ? null : $trimmedDescription;
        $trimmedLanguage = trim($language);
        $trimmedLevel = trim($cefrLevel);
        $trimmedStatus = trim($status);

        $errors = [];

        if ($trimmedTitle === '') {
            $errors[] = 'Tytuł talii jest wymagany.';
        } elseif (mb_strlen($trimmedTitle) > 150) {
            $errors[] = 'Tytuł talii może mieć maksymalnie 150 znaków.';
        }

        if (!array_key_exists($trimmedLanguage, Deck::ALLOWED_LANGUAGES)) {
            $errors[] = 'Wybrano nieprawidłowy język.';
        }

        if (!in_array($trimmedLevel, Deck::ALLOWED_CEFR_LEVELS, true)) {
            $errors[] = 'Wybrano nieprawidłowy poziom CEFR.';
        }

        if (!array_key_exists($trimmedStatus, Deck::ALLOWED_STATUSES)) {
            $errors[] = 'Wybrano nieprawidłowy status talii.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $this->title = $trimmedTitle;
        $this->description = $normalizedDescription;
        $this->language = $trimmedLanguage;
        $this->cefrLevel = $trimmedLevel;
        $this->status = $trimmedStatus;
    }

    public function equals(self $other): bool
    {
        return $this->title === $other->title
            && $this->description === $other->description
            && $this->language === $other->language
            && $this->cefrLevel === $other->cefrLevel
            && $this->status === $other->status;
    }
}
