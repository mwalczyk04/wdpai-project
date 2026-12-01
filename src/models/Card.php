<?php

declare(strict_types=1);

namespace App\Model;

use App\ValueObject\CardContent;
use DateTimeImmutable;

/**
 * Domain entity representing a single flashcard stored in PostgreSQL.
 */
final class Card
{
    public function __construct(
        private ?int $id,
        private int $deckId,
        private string $front,
        private string $back,
        private ?string $example = null,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getDeckId(): int
    {
        return $this->deckId;
    }

    public function getFront(): string
    {
        return $this->front;
    }

    public function setFront(string $front): void
    {
        $this->front = $front;
    }

    public function getBack(): string
    {
        return $this->back;
    }

    public function setBack(string $back): void
    {
        $this->back = $back;
    }

    public function getExample(): ?string
    {
        return $this->example;
    }

    public function setExample(?string $example): void
    {
        $this->example = $example;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function applyContent(CardContent $content): void
    {
        $this->front = $content->front;
        $this->back = $content->back;
        $this->example = $content->example;
    }

    public function hasExample(): bool
    {
        return $this->example !== null && $this->example !== '';
    }

    public function getShortExample(int $maxLength = 80): ?string
    {
        if (!$this->hasExample()) {
            return null;
        }

        $example = (string) $this->example;
        if (mb_strlen($example) <= $maxLength) {
            return $example;
        }

        return rtrim(mb_substr($example, 0, $maxLength)) . '...';
    }

    /**
     * Formats flashcard count using Polish noun inflection.
     */
    public static function formatCount(int $count): string
    {
        if ($count === 1) {
            return '1 karta';
        }

        $mod10 = $count % 10;
        $mod100 = $count % 100;
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return $count . ' karty';
        }

        return $count . ' kart';
    }
}
