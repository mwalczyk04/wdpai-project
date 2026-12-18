<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\CardProgress;
use DateTimeImmutable;
use PDO;

/**
 * PostgreSQL PDO repository managing per-user SRS flashcard progress.
 */
final class CardProgressRepository implements CardProgressRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    public function findByUserAndCard(int $userId, int $cardId): ?CardProgress
    {
        $statement = $this->database->prepare(
            'SELECT user_id, card_id, repetitions, interval_days, ease_factor, last_rating, last_reviewed_at, next_review_at
             FROM card_progress
             WHERE user_id = :user_id AND card_id = :card_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'card_id' => $cardId,
        ]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    /**
     * @return array<int, CardProgress>
     */
    public function findByUserAndDeck(int $userId, int $deckId): array
    {
        $statement = $this->database->prepare(
            'SELECT cp.user_id, cp.card_id, cp.repetitions, cp.interval_days, cp.ease_factor, cp.last_rating, cp.last_reviewed_at, cp.next_review_at
             FROM card_progress cp
             INNER JOIN cards c ON c.id = cp.card_id
             WHERE cp.user_id = :user_id AND c.deck_id = :deck_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'deck_id' => $deckId,
        ]);

        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $progress = $this->mapRow($row);
            $result[$progress->getCardId()] = $progress;
        }

        return $result;
    }

    public function upsert(CardProgress $progress): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO card_progress (
                user_id,
                card_id,
                repetitions,
                interval_days,
                ease_factor,
                last_rating,
                last_reviewed_at,
                next_review_at
            )
            VALUES (
                :user_id,
                :card_id,
                :repetitions,
                :interval_days,
                :ease_factor,
                :last_rating,
                :last_reviewed_at,
                :next_review_at
            )
            ON CONFLICT (user_id, card_id) DO UPDATE SET
                repetitions = EXCLUDED.repetitions,
                interval_days = EXCLUDED.interval_days,
                ease_factor = EXCLUDED.ease_factor,
                last_rating = EXCLUDED.last_rating,
                last_reviewed_at = EXCLUDED.last_reviewed_at,
                next_review_at = EXCLUDED.next_review_at'
        );

        $statement->bindValue('user_id', $progress->getUserId(), PDO::PARAM_INT);
        $statement->bindValue('card_id', $progress->getCardId(), PDO::PARAM_INT);
        $statement->bindValue('repetitions', $progress->getRepetitions(), PDO::PARAM_INT);
        $statement->bindValue('interval_days', $progress->getIntervalDays(), PDO::PARAM_INT);
        $statement->bindValue('ease_factor', number_format($progress->getEaseFactor(), 2, '.', ''));
        $statement->bindValue('last_rating', $progress->getLastRating());
        $statement->bindValue('last_reviewed_at', $progress->getLastReviewedAt()->format(DATE_ATOM));
        $statement->bindValue('next_review_at', $progress->getNextReviewAt()->format(DATE_ATOM));
        $statement->execute();
    }

    /**
     * @param list<int> $deckIds
     * @return array<int, int>
     */
    public function countDueByUserAndDeckIds(int $userId, array $deckIds): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $deckIds)));
        if ($uniqueIds === []) {
            return [];
        }

        $counts = [];
        foreach ($uniqueIds as $deckId) {
            $counts[$deckId] = 0;
        }

        $placeholders = implode(', ', array_fill(0, count($uniqueIds), '?'));
        $statement = $this->database->prepare(
            "SELECT c.deck_id, COUNT(*)::int AS due_count
             FROM cards c
             LEFT JOIN card_progress cp
                ON cp.card_id = c.id AND cp.user_id = ?
             WHERE c.deck_id IN ($placeholders)
               AND (cp.card_id IS NULL OR cp.next_review_at <= CURRENT_TIMESTAMP)
             GROUP BY c.deck_id"
        );

        $statement->execute(array_merge([$userId], $uniqueIds));

        foreach ($statement->fetchAll() as $row) {
            $counts[(int) $row['deck_id']] = (int) $row['due_count'];
        }

        return $counts;
    }

    /** @param array<string, mixed> $row */
    private function mapRow(array $row): CardProgress
    {
        return new CardProgress(
            (int) $row['user_id'],
            (int) $row['card_id'],
            (int) $row['repetitions'],
            (int) $row['interval_days'],
            (float) $row['ease_factor'],
            (string) $row['last_rating'],
            new DateTimeImmutable((string) $row['last_reviewed_at']),
            new DateTimeImmutable((string) $row['next_review_at']),
        );
    }
}
