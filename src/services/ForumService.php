<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\ForumThreadDTO;
use App\Exception\ValidationException;
use App\Model\ForumReply;
use App\Model\ForumThread;
use App\Model\User;
use App\Repository\ForumReplyRepositoryInterface;
use App\Repository\ForumThreadRepositoryInterface;
use PDO;
use Throwable;

/**
 * Coordinates forum thread and reply domain validation, queries, moderation, and voting.
 */
final class ForumService
{
    /** @var list<string> */
    public const array ALLOWED_SORTS = [
        'newest',
        'popular',
        'most_replied',
    ];

    public function __construct(
        private PDO $database,
        private ForumThreadRepositoryInterface $threadRepository,
        private ForumReplyRepositoryInterface $replyRepository,
    ) {
    }

    /** @return list<ForumThread> */
    public function listThreads(
        ?User $viewer,
        string $query = '',
        ?string $language = null,
        ?string $category = null,
        string $sort = 'newest',
    ): array {
        $viewerId = $viewer?->getId();
        $normalizedQuery = trim($query);

        $trimmedLang = $language !== null ? trim($language) : '';
        $normalizedLang = array_key_exists($trimmedLang, ForumThread::ALLOWED_LANGUAGES) ? $trimmedLang : null;

        $trimmedCat = $category !== null ? trim($category) : '';
        $normalizedCat = array_key_exists($trimmedCat, ForumThread::ALLOWED_CATEGORIES) ? $trimmedCat : null;

        $trimmedSort = trim($sort);
        $normalizedSort = in_array($trimmedSort, self::ALLOWED_SORTS, true) ? $trimmedSort : 'newest';

        return $this->threadRepository->findFiltered(
            $viewerId,
            $normalizedQuery,
            $normalizedLang,
            $normalizedCat,
            $normalizedSort,
        );
    }

    /** @return list<ForumThread> */
    public function getRecentThreads(int $limit = 3): array
    {
        return $this->threadRepository->findRecent($limit);
    }

    public function getThread(int $id, ?User $viewer = null): ?ForumThread
    {
        return $this->threadRepository->find($id, $viewer?->getId());
    }

    /** @return array{thread: ForumThread, replies: list<ForumReply>}|null */
    public function getThreadWithReplies(int $id, ?User $viewer = null): ?array
    {
        $viewerId = $viewer?->getId();
        $thread = $this->threadRepository->find($id, $viewerId);
        if ($thread === null) {
            return null;
        }

        return [
            'thread' => $thread,
            'replies' => $this->replyRepository->findByThreadId($id, $viewerId),
        ];
    }

    public function getReply(int $id, ?User $viewer = null): ?ForumReply
    {
        return $this->replyRepository->find($id, $viewer?->getId());
    }

    public function createThread(ForumThreadDTO $dto, User $author): ForumThread
    {
        $validated = $this->validateThreadDto($dto);

        $thread = new ForumThread(
            null,
            (int) $author->getId(),
            $validated['title'],
            $validated['body'],
            $validated['language'],
            $validated['category'],
        );
        $this->threadRepository->save($thread);

        return $thread;
    }

    public function updateThread(int $threadId, ForumThreadDTO $dto): ?ForumThread
    {
        $thread = $this->threadRepository->find($threadId);
        if ($thread === null) {
            return null;
        }

        $validated = $this->validateThreadDto($dto);
        $thread->setTitle($validated['title']);
        $thread->setBody($validated['body']);
        $thread->setLanguage($validated['language']);
        $thread->setCategory($validated['category']);

        $this->threadRepository->update($thread);

        return $this->threadRepository->find($threadId);
    }

    public function deleteThread(int $threadId): bool
    {
        return $this->threadRepository->delete($threadId);
    }

    public function togglePin(int $threadId): ?bool
    {
        $thread = $this->threadRepository->find($threadId);
        if ($thread === null) {
            return null;
        }

        $nextState = !$thread->isPinned();
        $this->threadRepository->setPinned($threadId, $nextState);

        return $nextState;
    }

    public function toggleLock(int $threadId): ?bool
    {
        $thread = $this->threadRepository->find($threadId);
        if ($thread === null) {
            return null;
        }

        $nextState = !$thread->isLocked();
        $this->threadRepository->setLocked($threadId, $nextState);

        return $nextState;
    }

    public function createReply(int $threadId, string $body, User $author): ?ForumReply
    {
        if ($this->threadRepository->find($threadId) === null) {
            return null;
        }

        $normalizedBody = $this->validateReplyBody($body);

        $reply = new ForumReply(
            null,
            $threadId,
            (int) $author->getId(),
            $normalizedBody,
        );
        $this->replyRepository->save($reply);

        return $reply;
    }

    public function updateReply(int $replyId, string $body): ?ForumReply
    {
        $existing = $this->replyRepository->find($replyId);
        if ($existing === null) {
            return null;
        }

        $normalizedBody = $this->validateReplyBody($body);
        $this->replyRepository->updateBody($replyId, $normalizedBody);

        return $this->replyRepository->find($replyId);
    }

    public function deleteReply(int $replyId): bool
    {
        return $this->replyRepository->delete($replyId);
    }

    /** @return array{threadId: int, votesCount: int, voted: bool}|null */
    public function toggleThreadVote(int $threadId, User $user): ?array
    {
        $userId = (int) $user->getId();

        return $this->runInTransaction(function () use ($threadId, $userId): ?array {
            if ($this->threadRepository->find($threadId) === null) {
                return null;
            }

            $result = $this->threadRepository->toggleVote($threadId, $userId);

            return [
                'threadId' => $threadId,
                'votesCount' => $result['votesCount'],
                'voted' => $result['voted'],
            ];
        });
    }

    /** @return array{replyId: int, votesCount: int, voted: bool}|null */
    public function toggleReplyVote(int $replyId, User $user): ?array
    {
        $userId = (int) $user->getId();

        return $this->runInTransaction(function () use ($replyId, $userId): ?array {
            if ($this->replyRepository->find($replyId) === null) {
                return null;
            }

            $result = $this->replyRepository->toggleVote($replyId, $userId);

            return [
                'replyId' => $replyId,
                'votesCount' => $result['votesCount'],
                'voted' => $result['voted'],
            ];
        });
    }

    /**
     * @return array{title: string, body: string, language: string, category: string}
     */
    private function validateThreadDto(ForumThreadDTO $dto): array
    {
        $title = trim($dto->title);
        $body = trim($dto->body);
        $language = trim($dto->language);
        $category = trim($dto->category);

        $errors = [];

        $titleLength = mb_strlen($title);
        if ($titleLength < 5 || $titleLength > 180) {
            $errors[] = 'Tytuł wątku musi mieć od 5 do 180 znaków.';
        }

        $bodyLength = mb_strlen($body);
        if ($bodyLength < 10 || $bodyLength > 5000) {
            $errors[] = 'Treść wątku musi mieć od 10 do 5000 znaków.';
        }

        if (!array_key_exists($language, ForumThread::ALLOWED_LANGUAGES)) {
            $errors[] = 'Wybierz poprawny język wątku.';
        }

        if (!array_key_exists($category, ForumThread::ALLOWED_CATEGORIES)) {
            $errors[] = 'Wybierz poprawną kategorię wątku.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'title' => $title,
            'body' => $body,
            'language' => $language,
            'category' => $category,
        ];
    }

    private function validateReplyBody(string $body): string
    {
        $normalized = trim($body);
        $length = mb_strlen($normalized);

        if ($length < 2 || $length > 3000) {
            throw new ValidationException(['Treść odpowiedzi musi mieć od 2 do 3000 znaków.']);
        }

        return $normalized;
    }

    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    private function runInTransaction(callable $operation): mixed
    {
        $startedHere = !$this->database->inTransaction();
        if ($startedHere) {
            $this->database->beginTransaction();
        }

        try {
            $result = $operation();
            if ($startedHere) {
                $this->database->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($startedHere && $this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
