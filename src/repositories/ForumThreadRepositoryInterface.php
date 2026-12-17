<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ForumThread;

/**
 * Data access contract for ForumThread entities and thread votes.
 */
interface ForumThreadRepositoryInterface
{
    /** @return list<ForumThread> */
    public function findFiltered(
        ?int $viewerUserId,
        string $query = '',
        ?string $language = null,
        ?string $category = null,
        string $sort = 'newest',
    ): array;

    /** @return list<ForumThread> */
    public function findRecent(int $limit = 3): array;

    public function find(int $id, ?int $viewerUserId = null): ?ForumThread;

    public function save(ForumThread $thread): void;

    public function update(ForumThread $thread): void;

    public function delete(int $id): bool;

    public function setPinned(int $id, bool $isPinned): bool;

    public function setLocked(int $id, bool $isLocked): bool;

    /** @return array{votesCount: int, voted: bool} */
    public function toggleVote(int $threadId, int $userId): array;
}
