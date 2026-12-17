<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Domain entity representing a reply inside a forum thread.
 */
final class ForumReply
{
    public function __construct(
        private ?int $id,
        private int $threadId,
        private int $userId,
        private string $body,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
        private string $authorName = '',
        private string $authorRole = User::ROLE_USER,
        private int $votesCount = 0,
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

    public function getThreadId(): int
    {
        return $this->threadId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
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

    public function isEdited(): bool
    {
        if ($this->createdAt === null || $this->updatedAt === null) {
            return false;
        }

        return ($this->updatedAt->getTimestamp() - $this->createdAt->getTimestamp()) > 1;
    }

    public function getAuthorInitials(): string
    {
        return ForumThread::buildInitials($this->authorName);
    }

    public function getFormattedTime(): string
    {
        return ForumThread::formatRelativeTime($this->createdAt);
    }
}
