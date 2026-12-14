<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Deck;
use App\Model\User;

/**
 * Persistence contract for Deck entities.
 */
interface DeckRepositoryInterface
{
    /** @return list<Deck> */
    public function findAll(): array;

    /** @return list<Deck> */
    public function findCatalogForUser(?User $user): array;

    /** @return list<Deck> */
    public function findCatalogFiltered(
        ?User $user,
        string $query = '',
        ?string $language = null,
        ?string $cefrLevel = null,
        string $sort = 'newest',
    ): array;

    /** @return list<Deck> */
    public function findRecent(int $limit = 6): array;

    /** @return list<Deck> */
    public function findRecentPublished(int $limit = 6): array;

    /** @return list<Deck> */
    public function findRecentByUserId(int $userId, int $limit = 6): array;

    public function find(int $id): ?Deck;

    public function save(Deck $deck): void;

    public function update(Deck $deck): void;

    public function delete(int $id): void;
}
