<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\AuthService;
use App\Service\CsrfService;
use JsonException;
use PDOException;

/**
 * Exposes JSON API endpoints for administrator user management.
 */
final class UserApiController extends AppController
{
    public const string ADMIN_USERS_CSRF_KEY = 'admin_users_api';

    public function __construct(
        private UserRepositoryInterface $userRepository,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): never
    {
        $this->requireAdminApi();

        try {
            $users = array_map(
                static fn (User $user): array => $user->toAdminArray(),
                $this->userRepository->findAll(),
            );
        } catch (PDOException $exception) {
            error_log('Admin users list error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się pobrać listy użytkowników.'], 500);
        }

        $this->json(['data' => $users]);
    }

    public function block(int $id): never
    {
        $admin = $this->requireAdminApi();
        $this->requireValidCsrfHeader();

        if ($id === (int) $admin->getId()) {
            $this->json(['error' => 'Nie możesz zablokować własnego konta.'], 422);
        }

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
            || !array_key_exists('isBlocked', $payload)
            || !is_bool($payload['isBlocked'])
        ) {
            $this->json(['error' => 'Pole isBlocked musi być typu boolean.'], 422);
        }

        try {
            $updated = $this->userRepository->setBlocked($id, $payload['isBlocked']);
        } catch (PDOException $exception) {
            error_log('Admin user block error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się zaktualizować statusu blokady.'], 500);
        }

        if (!$updated) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->json([
            'data' => [
                'id' => $id,
                'isBlocked' => $payload['isBlocked'],
            ],
        ]);
    }

    public function delete(int $id): never
    {
        $admin = $this->requireAdminApi();
        $this->requireValidCsrfHeader();

        if ($id === (int) $admin->getId()) {
            $this->json(['error' => 'Nie możesz usunąć własnego konta.'], 422);
        }

        try {
            $deleted = $this->userRepository->delete($id);
        } catch (PDOException $exception) {
            error_log('Admin user delete error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się usunąć użytkownika.'], 500);
        }

        if (!$deleted) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->noContent();
    }

    private function requireAdminApi(): User
    {
        $user = $this->getCurrentUser();
        if ($user === null || !$user->isAdmin()) {
            $this->json(['error' => 'Brak dostępu.'], 403);
        }

        return $user;
    }

    private function requireValidCsrfHeader(): void
    {
        $token = is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ? $_SERVER['HTTP_X_CSRF_TOKEN']
            : null;

        if (!($this->csrfService?->validateToken($token, self::ADMIN_USERS_CSRF_KEY) ?? false)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }
}
