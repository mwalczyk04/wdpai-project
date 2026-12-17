<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\ForumService;
use PDOException;

/**
 * Exposes JSON API endpoints for asynchronous forum thread and reply upvoting.
 */
final class ForumApiController extends AppController
{
    public const string FORUM_VOTE_CSRF_KEY = 'forum_vote_api';

    public function __construct(
        private ForumService $forumService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function voteThread(int $id): never
    {
        $user = $this->requireAuthenticatedApi();
        $this->requireValidCsrfHeader();

        try {
            $result = $this->forumService->toggleThreadVote($id, $user);
        } catch (PDOException $exception) {
            error_log('Forum thread vote error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się zapisać głosu.'], 500);
        }

        if ($result === null) {
            $this->json(['error' => 'Wątek nie istnieje.'], 404);
        }

        $this->json(['data' => $result]);
    }

    public function voteReply(int $id): never
    {
        $user = $this->requireAuthenticatedApi();
        $this->requireValidCsrfHeader();

        try {
            $result = $this->forumService->toggleReplyVote($id, $user);
        } catch (PDOException $exception) {
            error_log('Forum reply vote error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się zapisać głosu.'], 500);
        }

        if ($result === null) {
            $this->json(['error' => 'Odpowiedź nie istnieje.'], 404);
        }

        $this->json(['data' => $result]);
    }

    private function requireAuthenticatedApi(): User
    {
        $user = $this->getCurrentUser();
        if ($user === null) {
            $this->json(['error' => 'Zaloguj się, aby głosować na forum.'], 401);
        }

        return $user;
    }

    private function requireValidCsrfHeader(): void
    {
        $token = is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ? $_SERVER['HTTP_X_CSRF_TOKEN']
            : null;

        if (!($this->csrfService?->validateToken($token, self::FORUM_VOTE_CSRF_KEY) ?? false)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }
}
