<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ForumReply;
use DateTimeImmutable;
use PDO;

/**
 * PostgreSQL PDO repository managing forum replies and reply upvotes.
 */
final class ForumReplyRepository implements ForumReplyRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<ForumReply> */
    public function findByThreadId(int $threadId, ?int $viewerUserId = null): array
    {
        $params = ['thread_id' => $threadId];
        $viewerExpr = 'FALSE AS viewer_has_voted';
        if ($viewerUserId !== null) {
            $viewerExpr = 'EXISTS (SELECT 1 FROM forum_reply_votes rv_me WHERE rv_me.reply_id = r.id AND rv_me.user_id = :viewer_id) AS viewer_has_voted';
            $params['viewer_id'] = $viewerUserId;
        }

        $statement = $this->database->prepare(
            $this->baseSelectSql($viewerExpr)
            . ' WHERE r.thread_id = :thread_id ORDER BY r.created_at ASC, r.id ASC'
        );
        $statement->execute($params);

        $replies = [];
        foreach ($statement->fetchAll() as $row) {
            $replies[] = $this->mapRowToReply($row);
        }

        return $replies;
    }

    public function find(int $id, ?int $viewerUserId = null): ?ForumReply
    {
        $params = ['id' => $id];
        $viewerExpr = 'FALSE AS viewer_has_voted';
        if ($viewerUserId !== null) {
            $viewerExpr = 'EXISTS (SELECT 1 FROM forum_reply_votes rv_me WHERE rv_me.reply_id = r.id AND rv_me.user_id = :viewer_id) AS viewer_has_voted';
            $params['viewer_id'] = $viewerUserId;
        }

        $statement = $this->database->prepare(
            $this->baseSelectSql($viewerExpr) . ' WHERE r.id = :id'
        );
        $statement->execute($params);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToReply($row);
    }

    public function save(ForumReply $reply): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO forum_replies (thread_id, user_id, body)
             VALUES (:thread_id, :user_id, :body)
             RETURNING id'
        );
        $statement->execute([
            'thread_id' => $reply->getThreadId(),
            'user_id' => $reply->getUserId(),
            'body' => $reply->getBody(),
        ]);

        $reply->setId((int) $statement->fetchColumn());
    }

    public function updateBody(int $id, string $body): bool
    {
        $statement = $this->database->prepare(
            'UPDATE forum_replies
             SET body = :body,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'body' => $body,
        ]);

        return $statement->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM forum_replies WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /** @return array{votesCount: int, voted: bool} */
    public function toggleVote(int $replyId, int $userId): array
    {
        $deleteStmt = $this->database->prepare(
            'DELETE FROM forum_reply_votes
             WHERE reply_id = :reply_id AND user_id = :user_id
             RETURNING 1'
        );
        $deleteStmt->execute([
            'reply_id' => $replyId,
            'user_id' => $userId,
        ]);

        if ($deleteStmt->fetchColumn() !== false) {
            $voted = false;
        } else {
            $insertStmt = $this->database->prepare(
                'INSERT INTO forum_reply_votes (reply_id, user_id)
                 VALUES (:reply_id, :user_id)
                 ON CONFLICT DO NOTHING'
            );
            $insertStmt->execute([
                'reply_id' => $replyId,
                'user_id' => $userId,
            ]);
            $voted = true;
        }

        $countStmt = $this->database->prepare(
            'SELECT COUNT(*) FROM forum_reply_votes WHERE reply_id = :reply_id'
        );
        $countStmt->execute(['reply_id' => $replyId]);

        return [
            'votesCount' => (int) $countStmt->fetchColumn(),
            'voted' => $voted,
        ];
    }

    private function baseSelectSql(string $viewerExpr): string
    {
        return "SELECT
                    r.id,
                    r.thread_id,
                    r.user_id,
                    r.body,
                    r.created_at,
                    r.updated_at,
                    u.name AS author_name,
                    u.role AS author_role,
                    COALESCE(rv.votes_count, 0) AS votes_count,
                    {$viewerExpr}
                FROM forum_replies r
                INNER JOIN users u ON u.id = r.user_id
                LEFT JOIN (
                    SELECT reply_id, COUNT(*) AS votes_count
                    FROM forum_reply_votes
                    GROUP BY reply_id
                ) rv ON rv.reply_id = r.id";
    }

    /** @param array<string, mixed> $row */
    private function mapRowToReply(array $row): ForumReply
    {
        $votedRaw = $row['viewer_has_voted'];

        return new ForumReply(
            (int) $row['id'],
            (int) $row['thread_id'],
            (int) $row['user_id'],
            (string) $row['body'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
            (string) $row['author_name'],
            (string) $row['author_role'],
            (int) $row['votes_count'],
            $votedRaw === true || $votedRaw === 't' || $votedRaw === '1' || $votedRaw === 1,
        );
    }
}
