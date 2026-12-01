<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Card;

/**
 * Persistence contract for Card entities.
 */
interface CardRepositoryInterface
{
    /** @return list<Card> */
    public function findByDeckId(int $deckId): array;

    public function find(int $id): ?Card;

    public function save(Card $card): void;

    public function update(Card $card): void;

    public function deleteByIdAndDeckId(int $id, int $deckId): void;

    /**
     * @param list<int> $deckIds
     * @return array<int, int>
     */
    public function countByDeckIds(array $deckIds): array;
}
