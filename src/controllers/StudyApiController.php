<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ValidationException;
use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\SrsService;
use App\Service\TranslationService;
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
        ?TranslationService $translator = null,
    ) {
        parent::__construct($authService, $csrfService, $translator);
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
            $this->json(['error' => $this->t('api.invalid_json')], 400);
        }

        if (
            !is_array($payload)
            || !array_key_exists('rating', $payload)
            || !is_string($payload['rating'])
        ) {
            $this->json(['error' => $this->t('api.study_rating_required')], 422);
        }

        try {
            $result = $this->srsService->recordReview($user, $id, $payload['rating']);
        } catch (ValidationException $exception) {
            $this->json(['error' => implode(' ', $exception->getErrors())], 422);
        } catch (PDOException $exception) {
            error_log('SRS card review error: ' . $exception->getMessage());
            $this->json(['error' => $this->t('api.study_save_error')], 500);
        }

        if ($result['status'] === 'not_found') {
            $this->json(['error' => $this->t('api.study_card_not_found')], 404);
        }

        if ($result['status'] === 'forbidden') {
            $this->json(['error' => $this->t('api.study_card_forbidden')], 403);
        }

        $this->json(['data' => $result['progress']->toArray()]);
    }

    private function requireAuthenticatedApi(): User
    {
        $user = $this->getCurrentUser();
        if ($user === null) {
            $this->json(['error' => $this->t('api.study_auth_required')], 401);
        }

        return $user;
    }

    private function requireValidCsrfHeader(): void
    {
        $token = is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ? $_SERVER['HTTP_X_CSRF_TOKEN']
            : null;

        if (!($this->csrfService?->validateToken($token, self::STUDY_REVIEW_CSRF_KEY) ?? false)) {
            $this->json(['error' => $this->t('api.csrf_invalid')], 403);
        }
    }
}
