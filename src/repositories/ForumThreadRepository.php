<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ForumThread;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/**
 * PostgreSQL PDO repository managing forum threads, filters, moderation flags, and votes.
 */
final class ForumThreadRepository implements ForumThreadRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<ForumThread> */
    public function findFiltered(
        ?int $viewerUserId,
        string $query = '',
        ?string $language = null,
        ?string $category = null,
        string $sort = 'newest',
    ): array {
        $where = [];
        $params = [];

        $trimmedQuery = trim($query);
        if ($trimmedQuery !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedQuery);
            $pattern = '%' . $escaped . '%';
            $where[] = "(t.title ILIKE :search_title ESCAPE '!' OR t.body ILIKE :search_body ESCAPE '!')";
            $params['search_title'] = $pattern;
            $params['search_body'] = $pattern;
        }

        if ($language !== null && $language !== '') {
            $where[] = 't.language = :language';
            $params['language'] = $language;
        }

        if ($category !== null && $category !== '') {
            $where[] = 't.category = :category';
            $params['category'] = $category;
        }

        $viewerExpr = 'FALSE AS viewer_has_voted';
        if ($viewerUserId !== null) {
            $viewerExpr = 'EXISTS (SELECT 1 FROM forum_thread_votes tv_me WHERE tv_me.thread_id = t.id AND tv_me.user_id = :viewer_id) AS viewer_has_voted';
            $params['viewer_id'] = $viewerUserId;
        }

        $orderBy = match ($sort) {
            'popular' => 'ORDER BY t.is_pinned DESC, votes_count DESC, t.created_at DESC, t.id DESC',
            'most_replied' => 'ORDER BY t.is_pinned DESC, replies_count DESC, t.created_at DESC, t.id DESC',
            default => 'ORDER BY t.is_pinned DESC, t.created_at DESC, t.id DESC',
        };

        $sql = $this->baseSelectSql($viewerExpr);
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ' . $orderBy;

        $statement = $this->database->prepare($sql);
        $statement->execute($params);

        return $this->mapRowsToThreads($statement->fetchAll());
    }

    /** @return list<ForumThread> */
    public function findRecent(int $limit = 3): array
    {
        $sql = $this->baseSelectSql('FALSE AS viewer_has_voted')
            . ' ORDER BY t.created_at DESC, t.id DESC LIMIT :limit';

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRowsToThreads($statement->fetchAll());
    }

    public function find(int $id, ?int $viewerUserId = null): ?ForumThread
    {
        $params = ['id' => $id];
        $viewerExpr = 'FALSE AS viewer_has_voted';
        if ($viewerUserId !== null) {
            $viewerExpr = 'EXISTS (SELECT 1 FROM forum_thread_votes tv_me WHERE tv_me.thread_id = t.id AND tv_me.user_id = :viewer_id) AS viewer_has_voted';
            $params['viewer_id'] = $viewerUserId;
        }

        $statement = $this->database->prepare(
            $this->baseSelectSql($viewerExpr) . ' WHERE t.id = :id'
        );
        $statement->execute($params);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToThread($row);
    }

    public function save(ForumThread $thread): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO forum_threads (user_id, title, body, language, category, is_pinned, is_locked)
             VALUES (:user_id, :title, :body, :language, :category, :is_pinned, :is_locked)
             RETURNING id'
        );
        $statement->bindValue('user_id', $thread->getUserId(), PDO::PARAM_INT);
        $statement->bindValue('title', $thread->getTitle());
        $statement->bindValue('body', $thread->getBody());
        $statement->bindValue('language', $thread->getLanguage());
        $statement->bindValue('category', $thread->getCategory());
        $statement->bindValue('is_pinned', $thread->isPinned(), PDO::PARAM_BOOL);
        $statement->bindValue('is_locked', $thread->isLocked(), PDO::PARAM_BOOL);
        $statement->execute();

        $thread->setId((int) $statement->fetchColumn());
    }

    public function update(ForumThread $thread): void
    {
        if ($thread->getId() === null) {
            throw new InvalidArgumentException('Nie można zaktualizować wątku bez id.');
        }

        $statement = $this->database->prepare(
            'UPDATE forum_threads
             SET title = :title,
                 body = :body,
                 language = :language,
                 category = :category,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $thread->getId(),
            'title' => $thread->getTitle(),
            'body' => $thread->getBody(),
            'language' => $thread->getLanguage(),
            'category' => $thread->getCategory(),
        ]);
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM forum_threads WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function setPinned(int $id, bool $isPinned): bool
    {
        $statement = $this->database->prepare(
            'UPDATE forum_threads
             SET is_pinned = :is_pinned
             WHERE id = :id'
        );
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->bindValue('is_pinned', $isPinned, PDO::PARAM_BOOL);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function setLocked(int $id, bool $isLocked): bool
    {
        $statement = $this->database->prepare(
            'UPDATE forum_threads
             SET is_locked = :is_locked
             WHERE id = :id'
        );
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->bindValue('is_locked', $isLocked, PDO::PARAM_BOOL);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    /** @return array{votesCount: int, voted: bool} */
    public function toggleVote(int $threadId, int $userId): array
    {
        $deleteStmt = $this->database->prepare(
            'DELETE FROM forum_thread_votes
             WHERE thread_id = :thread_id AND user_id = :user_id
             RETURNING 1'
        );
        $deleteStmt->execute([
            'thread_id' => $threadId,
            'user_id' => $userId,
        ]);

        if ($deleteStmt->fetchColumn() !== false) {
            $voted = false;
        } else {
            $insertStmt = $this->database->prepare(
                'INSERT INTO forum_thread_votes (thread_id, user_id)
                 VALUES (:thread_id, :user_id)
                 ON CONFLICT DO NOTHING'
            );
            $insertStmt->execute([
                'thread_id' => $threadId,
                'user_id' => $userId,
            ]);
            $voted = true;
        }

        $countStmt = $this->database->prepare(
            'SELECT COUNT(*) FROM forum_thread_votes WHERE thread_id = :thread_id'
        );
        $countStmt->execute(['thread_id' => $threadId]);

        return [
            'votesCount' => (int) $countStmt->fetchColumn(),
            'voted' => $voted,
        ];
    }

    private function baseSelectSql(string $viewerExpr): string
    {
        return "SELECT
                    t.id,
                    t.user_id,
                    t.title,
                    t.body,
                    t.language,
                    t.category,
                    t.is_pinned,
                    t.is_locked,
                    t.created_at,
                    t.updated_at,
                    u.name AS author_name,
                    u.role AS author_role,
                    COALESCE(tv.votes_count, 0) AS votes_count,
                    COALESCE(rc.replies_count, 0) AS replies_count,
                    {$viewerExpr}
                FROM forum_threads t
                INNER JOIN users u ON u.id = t.user_id
                LEFT JOIN (
                    SELECT thread_id, COUNT(*) AS votes_count
                    FROM forum_thread_votes
                    GROUP BY thread_id
                ) tv ON tv.thread_id = t.id
                LEFT JOIN (
                    SELECT thread_id, COUNT(*) AS replies_count
                    FROM forum_replies
                    GROUP BY thread_id
                ) rc ON rc.thread_id = t.id";
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<ForumThread>
     */
    private function mapRowsToThreads(array $rows): array
    {
        $threads = [];
        foreach ($rows as $row) {
            $threads[] = $this->mapRowToThread($row);
        }

        return $threads;
    }

    /** @param array<string, mixed> $row */
    private function mapRowToThread(array $row): ForumThread
    {
        return new ForumThread(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['title'],
            (string) $row['body'],
            (string) $row['language'],
            (string) $row['category'],
            $this->parseBool($row['is_pinned']),
            $this->parseBool($row['is_locked']),
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
            (string) $row['author_name'],
            (string) $row['author_role'],
            (int) $row['votes_count'],
            (int) $row['replies_count'],
            $this->parseBool($row['viewer_has_voted']),
        );
    }

    private function parseBool(mixed $value): bool
    {
        return $value === true || $value === 't' || $value === '1' || $value === 1;
    }
}
