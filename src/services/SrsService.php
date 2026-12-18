<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ValidationException;
use App\Model\Card;
use App\Model\CardProgress;
use App\Model\Deck;
use App\Model\User;
use App\Repository\CardProgressRepositoryInterface;
use App\Repository\CardRepositoryInterface;
use App\Repository\DeckRepositoryInterface;
use DateTimeImmutable;

/**
 * Coordinates SM-2 spaced repetition scheduling and due flashcard queries.
 */
final class SrsService
{
    public function __construct(
        private CardProgressRepositoryInterface $progressRepository,
        private CardRepositoryInterface $cardRepository,
        private DeckRepositoryInterface $deckRepository,
    ) {
    }

    /**
     * Computes the next SM-2 scheduling state for a flashcard review.
     */
    public function calculateNextProgress(
        int $userId,
        int $cardId,
        string $rating,
        ?CardProgress $current,
        ?DateTimeImmutable $now = null,
    ): CardProgress {
        $normalizedRating = strtolower(trim($rating));
        if (!in_array($normalizedRating, CardProgress::ALLOWED_RATINGS, true)) {
            throw new ValidationException(['Nieprawidłowa ocena powtórki. Dozwolone: again, hard, good, easy.']);
        }

        $reviewedAt = $now ?? new DateTimeImmutable();
        $reps = $current?->getRepetitions() ?? 0;
        $interval = $current?->getIntervalDays() ?? 0;
        $ef = $current?->getEaseFactor() ?? CardProgress::DEFAULT_EASE_FACTOR;

        switch ($normalizedRating) {
            case 'again':
                $nextReps = 0;
                $nextInterval = 0;
                $nextEf = max(CardProgress::MIN_EASE_FACTOR, round($ef - 0.20, 2));
                break;

            case 'hard':
                $nextReps = max(1, $reps);
                $nextInterval = $interval <= 0 ? 1 : max(1, (int) round($interval * 1.2));
                $nextEf = max(CardProgress::MIN_EASE_FACTOR, round($ef - 0.15, 2));
                break;

            case 'good':
                $nextInterval = match ($reps) {
                    0 => 1,
                    1 => 6,
                    default => max(1, (int) round($interval * $ef)),
                };
                $nextReps = $reps + 1;
                $nextEf = $ef;
                break;

            case 'easy':
                $nextInterval = match ($reps) {
                    0 => 4,
                    1 => 10,
                    default => max(2, (int) round($interval * $ef * 1.3)),
                };
                $nextReps = $reps + 1;
                $nextEf = min(CardProgress::MAX_EASE_FACTOR, round($ef + 0.15, 2));
                break;
        }

        $nextInterval = min(CardProgress::MAX_INTERVAL_DAYS, max(0, $nextInterval));
        $nextReviewAt = $nextInterval === 0
            ? $reviewedAt
            : $reviewedAt->modify('+' . $nextInterval . ' days');

        return new CardProgress(
            $userId,
            $cardId,
            $nextReps,
            $nextInterval,
            $nextEf,
            $normalizedRating,
            $reviewedAt,
            $nextReviewAt,
        );
    }

    /**
     * Validates authorization and saves a card review for the authenticated user.
     *
     * @return array{status: 'ok', progress: CardProgress}|array{status: 'not_found'|'forbidden'}
     */
    public function recordReview(User $user, int $cardId, string $rating, ?DateTimeImmutable $now = null): array
    {
        $normalizedRating = strtolower(trim($rating));
        if (!in_array($normalizedRating, CardProgress::ALLOWED_RATINGS, true)) {
            throw new ValidationException(['Nieprawidłowa ocena powtórki. Dozwolone: again, hard, good, easy.']);
        }

        $card = $this->cardRepository->find($cardId);
        if ($card === null) {
            return ['status' => 'not_found'];
        }

        $deck = $this->deckRepository->find($card->getDeckId());
        if ($deck === null) {
            return ['status' => 'not_found'];
        }

        if (!$deck->canBeViewedBy($user)) {
            return ['status' => 'forbidden'];
        }

        $userId = (int) $user->getId();
        $current = $this->progressRepository->findByUserAndCard($userId, $cardId);
        $next = $this->calculateNextProgress($userId, $cardId, $normalizedRating, $current, $now);
        $this->progressRepository->upsert($next);

        return [
            'status' => 'ok',
            'progress' => $next,
        ];
    }

    /**
     * @return array<int, CardProgress> Keyed by card_id
     */
    public function getDeckProgressForUser(User $user, int $deckId): array
    {
        return $this->progressRepository->findByUserAndDeck((int) $user->getId(), $deckId);
    }

    /**
     * @param list<int> $deckIds
     * @return array<int, int> Keyed by deck_id
     */
    public function getDueCountsByDeckIds(User $user, array $deckIds): array
    {
        return $this->progressRepository->countDueByUserAndDeckIds((int) $user->getId(), $deckIds);
    }

    /**
     * @param list<Deck> $decks
     * @return array<int, int> Keyed by deck_id
     */
    public function getDueCountsForDecks(?User $user, array $decks): array
    {
        if ($user === null) {
            return [];
        }

        $deckIds = [];
        foreach ($decks as $deck) {
            $id = $deck->getId();
            if ($id !== null) {
                $deckIds[] = (int) $id;
            }
        }

        return $this->progressRepository->countDueByUserAndDeckIds((int) $user->getId(), $deckIds);
    }

    /**
     * Returns the earliest upcoming review timestamp among cards in a deck.
     *
     * @param list<Card> $cards
     * @param array<int, CardProgress> $progressByCardId
     */
    public function findNearestNextReview(
        array $cards,
        array $progressByCardId,
        ?DateTimeImmutable $now = null,
    ): ?DateTimeImmutable {
        $reference = $now ?? new DateTimeImmutable();
        $nearest = null;

        foreach ($cards as $card) {
            $cardId = (int) $card->getId();
            $progress = $progressByCardId[$cardId] ?? null;
            if ($progress === null) {
                continue;
            }

            $nextReviewAt = $progress->getNextReviewAt();
            if ($nextReviewAt <= $reference) {
                continue;
            }

            if ($nearest === null || $nextReviewAt < $nearest) {
                $nearest = $nextReviewAt;
            }
        }

        return $nearest;
    }

    public static function formatNextReviewLabel(
        ?DateTimeImmutable $nextReviewAt,
        ?DateTimeImmutable $now = null,
    ): ?string {
        if ($nextReviewAt === null) {
            return null;
        }

        $reference = $now ?? new DateTimeImmutable();
        $diffSeconds = $nextReviewAt->getTimestamp() - $reference->getTimestamp();
        if ($diffSeconds <= 0) {
            return 'dzisiaj';
        }

        $days = (int) ceil($diffSeconds / 86400);
        if ($days <= 1) {
            return 'jutro (' . $nextReviewAt->format('d.m.Y') . ')';
        }

        if ($days <= 7) {
            return 'za ' . $days . ' dni (' . $nextReviewAt->format('d.m.Y') . ')';
        }

        return $nextReviewAt->format('d.m.Y');
    }
}
