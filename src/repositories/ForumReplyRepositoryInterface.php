<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ForumReply;

/**
 * Data access contract for ForumReply entities and reply votes.
 */
interface ForumReplyRepositoryInterface
{
    /** @return list<ForumReply> */
    public function findByThreadId(int $threadId, ?int $viewerUserId = null): array;

    public function find(int $id, ?int $viewerUserId = null): ?ForumReply;

    public function save(ForumReply $reply): void;

    public function updateBody(int $id, string $body): bool;

    public function delete(int $id): bool;

    /** @return array{votesCount: int, voted: bool} */
    public function toggleVote(int $replyId, int $userId): array;
}
