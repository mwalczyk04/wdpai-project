<?php

declare(strict_types=1);

namespace App\Model;

use App\ValueObject\DeckMetadata;
use DateTimeImmutable;

/**
 * Domain entity representing a flashcard deck stored in PostgreSQL.
 */
final class Deck
{
    /** @var array<string, string> */
    public const array ALLOWED_LANGUAGES = [
        'en' => 'Angielski',
        'es' => 'Hiszpański',
        'de' => 'Niemiecki',
        'it' => 'Włoski',
        'fr' => 'Francuski',
    ];

    /** @var list<string> */
    public const array ALLOWED_CEFR_LEVELS = [
        'A1',
        'A2',
        'B1',
        'B2',
        'C1',
        'C2',
    ];

    /** @var array<string, string> */
    public const array ALLOWED_STATUSES = [
        'published' => 'Opublikowana',
        'draft' => 'Szkic',
        'archived' => 'Zarchiwizowana',
    ];

    public function __construct(
        private ?int $id,
        private int $userId,
        private string $title,
        private ?string $description,
        private string $language,
        private string $cefrLevel,
        private string $status,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
        private ?string $coverPath = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && $this->userId === $userId;
    }

    public function canBeViewedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->status === 'published'
            || $user->isAdmin()
            || $this->isOwnedBy($user->getId());
    }

    public function canBeManagedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isAdmin() || $this->isOwnedBy($user->getId());
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function setLanguage(string $language): void
    {
        $this->language = $language;
    }

    public function getCefrLevel(): string
    {
        return $this->cefrLevel;
    }

    public function setCefrLevel(string $cefrLevel): void
    {
        $this->cefrLevel = $cefrLevel;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getCoverPath(): ?string
    {
        return $this->coverPath;
    }

    public function setCoverPath(?string $coverPath): void
    {
        $this->coverPath = $coverPath;
    }

    public function getLanguageCode(): string
    {
        return strtoupper($this->language);
    }

    public function getLanguageLabel(): string
    {
        return self::ALLOWED_LANGUAGES[$this->language] ?? strtoupper($this->language);
    }

    public function getStatusLabel(): string
    {
        return self::ALLOWED_STATUSES[$this->status] ?? $this->status;
    }

    public function getShortDescription(int $maxLength = 80): string
    {
        if ($this->description === null || $this->description === '') {
            return 'Brak opisu';
        }

        if (mb_strlen($this->description) <= $maxLength) {
            return $this->description;
        }

        return rtrim(mb_substr($this->description, 0, $maxLength)) . '...';
    }

    public function applyMetadata(DeckMetadata $metadata): void
    {
        $this->title = $metadata->title;
        $this->description = $metadata->description;
        $this->language = $metadata->language;
        $this->cefrLevel = $metadata->cefrLevel;
        $this->status = $metadata->status;
    }
}
