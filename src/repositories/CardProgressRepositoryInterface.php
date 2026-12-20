<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\CardProgress;

/**
 * Persistence contract for user SRS flashcard progress.
 */
interface CardProgressRepositoryInterface
{
    public function findByUserAndCard(int $userId, int $cardId): ?CardProgress;

    /**
     * @return array<int, CardProgress> Keyed by card_id
     */
    public function findByUserAndDeck(int $userId, int $deckId): array;

    public function upsert(CardProgress $progress): void;

    /**
     * @param list<int> $deckIds
     * @return array<int, int> Keyed by deck_id
     */
    public function countDueByUserAndDeckIds(int $userId, array $deckIds): array;

    /**
     * @return list<array{userId: int, name: string, email: string, dueCount: int}>
     */
    public function findUsersWithDueCards(string $todayDate, bool $ignoreSentToday = false): array;
}
