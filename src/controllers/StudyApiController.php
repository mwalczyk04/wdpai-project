<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ValidationException;
use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\SrsService;
use JsonException;
use PDOException;

/**
 * Exposes JSON API endpoints for recording spaced repetition flashcard reviews.
 */
final class StudyApiController extends AppController
{
    public const string STUDY_REVIEW_CSRF_KEY = 'study_review_api';

    public function __construct(
        private SrsService $srsService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function review(int $id): never
    {
        $user = $this->requireAuthenticatedApi();
        $this->requireValidCsrfHeader();

        $rawBody = file_get_contents('php://input');
        try {
            $payload = json_decode(
                $rawBody === false ? '' : $rawBody,
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException) {
            $this->json(['error' => 'Niepoprawny JSON.'], 400);
        }

        if (
            !is_array($payload)
            || !array_key_exists('rating', $payload)
            || !is_string($payload['rating'])
        ) {
            $this->json(['error' => 'Pole rating jest wymagane.'], 422);
        }

        try {
            $result = $this->srsService->recordReview($user, $id, $payload['rating']);
        } catch (ValidationException $exception) {
            $this->json(['error' => implode(' ', $exception->getErrors())], 422);
        } catch (PDOException $exception) {
            error_log('SRS card review error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się zapisać oceny fiszki.'], 500);
        }

        if ($result['status'] === 'not_found') {
            $this->json(['error' => 'Fiszka nie istnieje.'], 404);
        }

        if ($result['status'] === 'forbidden') {
            $this->json(['error' => 'Brak dostępu do tej fiszki.'], 403);
        }

        $this->json(['data' => $result['progress']->toArray()]);
    }

    private function requireAuthenticatedApi(): User
    {
        $user = $this->getCurrentUser();
        if ($user === null) {
            $this->json(['error' => 'Zaloguj się, aby zapisywać postępy nauki.'], 401);
        }

        return $user;
    }

    private function requireValidCsrfHeader(): void
    {
        $token = is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ? $_SERVER['HTTP_X_CSRF_TOKEN']
            : null;

        if (!($this->csrfService?->validateToken($token, self::STUDY_REVIEW_CSRF_KEY) ?? false)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }
}
