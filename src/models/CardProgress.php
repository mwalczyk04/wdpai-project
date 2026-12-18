<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Domain entity representing a user's SM-2 spaced repetition state for a single flashcard.
 */
final class CardProgress
{
    /** @var list<string> */
    public const array ALLOWED_RATINGS = [
        'again',
        'hard',
        'good',
        'easy',
    ];

    public const float DEFAULT_EASE_FACTOR = 2.50;
    public const float MIN_EASE_FACTOR = 1.30;
    public const float MAX_EASE_FACTOR = 3.50;
    public const int MAX_INTERVAL_DAYS = 3650;

    public function __construct(
        private int $userId,
        private int $cardId,
        private int $repetitions,
        private int $intervalDays,
        private float $easeFactor,
        private string $lastRating,
        private DateTimeImmutable $lastReviewedAt,
        private DateTimeImmutable $nextReviewAt,
    ) {
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCardId(): int
    {
        return $this->cardId;
    }

    public function getRepetitions(): int
    {
        return $this->repetitions;
    }

    public function getIntervalDays(): int
    {
        return $this->intervalDays;
    }

    public function getEaseFactor(): float
    {
        return $this->easeFactor;
    }

    public function getLastRating(): string
    {
        return $this->lastRating;
    }

    public function getLastReviewedAt(): DateTimeImmutable
    {
        return $this->lastReviewedAt;
    }

    public function getNextReviewAt(): DateTimeImmutable
    {
        return $this->nextReviewAt;
    }

    public function isDue(?DateTimeImmutable $now = null): bool
    {
        return $this->nextReviewAt <= ($now ?? new DateTimeImmutable());
    }

    /**
     * @return array{
     *     cardId: int,
     *     rating: string,
     *     repetitions: int,
     *     intervalDays: int,
     *     easeFactor: float,
     *     lastReviewedAt: string,
     *     nextReviewAt: string
     * }
     */
    public function toArray(): array
    {
        return [
            'cardId' => $this->cardId,
            'rating' => $this->lastRating,
            'repetitions' => $this->repetitions,
            'intervalDays' => $this->intervalDays,
            'easeFactor' => round($this->easeFactor, 2),
            'lastReviewedAt' => $this->lastReviewedAt->format(DATE_ATOM),
            'nextReviewAt' => $this->nextReviewAt->format(DATE_ATOM),
        ];
    }
}
