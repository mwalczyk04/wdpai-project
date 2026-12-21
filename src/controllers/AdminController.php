<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\TranslationService;

/**
 * Handles HTML pages reserved for administrators.
 */
final class AdminController extends AppController
{
    public function __construct(
        AuthService $authService,
        CsrfService $csrfService,
        ?TranslationService $translator = null,
    ) {
        parent::__construct($authService, $csrfService, $translator);
    }

    public function users(): void
    {
        $user = $this->requireAuthenticatedUser($this->t('auth.notice_admin_users'));
        if ($user === null) {
            return;
        }

        if (!$user->isAdmin()) {
            $this->renderForbidden($this->t('admin.forbidden'));
            return;
        }

        $this->render('admin-users', [
            'pageTitle' => $this->t('admin.page_title'),
            'csrfToken' => $this->csrfService?->getToken(UserApiController::ADMIN_USERS_CSRF_KEY) ?? '',
            'currentUserId' => (int) $user->getId(),
            'styles' => ['/css/users.css'],
            'scripts' => ['/js/users.js'],
        ]);
    }
}
