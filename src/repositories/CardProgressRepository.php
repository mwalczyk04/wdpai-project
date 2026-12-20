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

    /**
     * @return list<array{userId: int, name: string, email: string, dueCount: int}>
     */
    public function findUsersWithDueCards(string $todayDate, bool $ignoreSentToday = false): array
    {
        $statement = $this->database->prepare(
            "WITH due_cards AS (
                SELECT cp.user_id, cp.card_id
                FROM card_progress cp
                INNER JOIN cards c ON c.id = cp.card_id
                INNER JOIN decks d ON d.id = c.deck_id
                WHERE d.status <> 'archived'
                  AND cp.next_review_at <= CURRENT_TIMESTAMP
                UNION
                SELECT d.user_id, c.id AS card_id
                FROM decks d
                INNER JOIN cards c ON c.deck_id = d.id
                LEFT JOIN card_progress cp
                    ON cp.card_id = c.id AND cp.user_id = d.user_id
                WHERE d.status <> 'archived'
                  AND cp.card_id IS NULL
            )
            SELECT u.id AS user_id, u.name, u.email, COUNT(dc.card_id)::int AS due_count
            FROM users u
            INNER JOIN due_cards dc ON dc.user_id = u.id
            WHERE u.is_blocked = FALSE
              AND (:force = 1 OR u.last_reminder_sent_on IS DISTINCT FROM CAST(:today AS DATE))
            GROUP BY u.id, u.name, u.email
            ORDER BY u.id ASC"
        );
        $statement->bindValue('force', $ignoreSentToday ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue('today', $todayDate);
        $statement->execute();

        $results = [];
        foreach ($statement->fetchAll() as $row) {
            $results[] = [
                'userId' => (int) $row['user_id'],
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'dueCount' => (int) $row['due_count'],
            ];
        }

        return $results;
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
