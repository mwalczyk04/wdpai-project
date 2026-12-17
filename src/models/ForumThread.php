<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Domain entity representing a community forum discussion thread.
 */
final class ForumThread
{
    /** @var array<string, string> */
    public const array ALLOWED_LANGUAGES = [
        'general' => 'Ogólny',
        'en' => 'Angielski',
        'es' => 'Hiszpański',
        'de' => 'Niemiecki',
        'it' => 'Włoski',
        'fr' => 'Francuski',
    ];

    /** @var array<string, string> */
    public const array ALLOWED_CATEGORIES = [
        'grammar' => 'Gramatyka',
        'vocabulary' => 'Słownictwo',
        'pronunciation' => 'Wymowa',
        'resources' => 'Materiały',
        'general' => 'Ogólne',
    ];

    public function __construct(
        private ?int $id,
        private int $userId,
        private string $title,
        private string $body,
        private string $language,
        private string $category,
        private bool $isPinned = false,
        private bool $isLocked = false,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
        private string $authorName = '',
        private string $authorRole = User::ROLE_USER,
        private int $votesCount = 0,
        private int $repliesCount = 0,
        private bool $viewerHasVoted = false,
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

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function setLanguage(string $language): void
    {
        $this->language = $language;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function isPinned(): bool
    {
        return $this->isPinned;
    }

    public function setPinned(bool $isPinned): void
    {
        $this->isPinned = $isPinned;
    }

    public function isLocked(): bool
    {
        return $this->isLocked;
    }

    public function setLocked(bool $isLocked): void
    {
        $this->isLocked = $isLocked;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function getAuthorRole(): string
    {
        return $this->authorRole;
    }

    public function isAuthorAdmin(): bool
    {
        return $this->authorRole === User::ROLE_ADMIN;
    }

    public function getVotesCount(): int
    {
        return $this->votesCount;
    }

    public function getRepliesCount(): int
    {
        return $this->repliesCount;
    }

    public function hasViewerVoted(): bool
    {
        return $this->viewerHasVoted;
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && $this->userId === $userId;
    }

    public function canBeManagedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isAdmin() || $this->isOwnedBy($user->getId());
    }

    public function canReceiveRepliesFrom(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return !$this->isLocked || $user->isAdmin();
    }

    public function isEdited(): bool
    {
        if ($this->createdAt === null || $this->updatedAt === null) {
            return false;
        }

        return ($this->updatedAt->getTimestamp() - $this->createdAt->getTimestamp()) > 1;
    }

    public function getLanguageLabel(): string
    {
        return self::ALLOWED_LANGUAGES[$this->language] ?? strtoupper($this->language);
    }

    public function getCategoryLabel(): string
    {
        return self::ALLOWED_CATEGORIES[$this->category] ?? $this->category;
    }

    public function getAuthorInitials(): string
    {
        return self::buildInitials($this->authorName);
    }

    public function getExcerpt(int $maxLength = 160): string
    {
        $normalized = trim((string) (preg_replace('/\s+/u', ' ', $this->body) ?? $this->body));
        if (mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return rtrim(mb_substr($normalized, 0, max(1, $maxLength - 1))) . '…';
    }

    public static function buildInitials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return 'U';
        }

        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }

    public static function formatReplyCount(int $count): string
    {
        if ($count === 1) {
            return '1 odpowiedź';
        }

        $mod100 = $count % 100;
        $mod10 = $count % 10;

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return $count . ' odpowiedzi';
        }

        return $count . ' odpowiedzi';
    }

    public static function formatRelativeTime(?DateTimeImmutable $date): string
    {
        if ($date === null) {
            return 'przed chwilą';
        }

        $diff = time() - $date->getTimestamp();
        if ($diff < 60) {
            return 'przed chwilą';
        }

        $minutes = (int) floor($diff / 60);
        if ($minutes < 60) {
            return $minutes . ' min temu';
        }

        $hours = (int) floor($diff / 3600);
        if ($hours < 24) {
            return $hours . ' godz. temu';
        }

        $days = (int) floor($diff / 86400);
        if ($days <= 7) {
            return $days === 1 ? '1 dzień temu' : $days . ' dni temu';
        }

        return $date->format('d.m.Y');
    }
}
