<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;

/**
 * Handles HTML pages reserved for administrators.
 */
final class AdminController extends AppController
{
    public function __construct(
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function users(): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się jako administrator, aby otworzyć panel użytkowników.');
        if ($user === null) {
            return;
        }

        if (!$user->isAdmin()) {
            $this->renderForbidden('Dostęp do panelu użytkowników mają wyłącznie administratorzy.');
            return;
        }

        $this->render('admin-users', [
            'pageTitle' => 'VocabHub — Użytkownicy',
            'csrfToken' => $this->csrfService?->getToken(UserApiController::ADMIN_USERS_CSRF_KEY) ?? '',
            'currentUserId' => (int) $user->getId(),
            'styles' => ['/css/users.css'],
            'scripts' => ['/js/users.js'],
        ]);
    }
}
