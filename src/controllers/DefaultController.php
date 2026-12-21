<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\ForumService;
use App\Service\SrsService;
use App\Service\TranslationService;

/**
 * Handles the home dashboard, locale switching, and fallback 404 view.
 */
final class DefaultController extends AppController
{
    public const string LOCALE_CSRF_KEY = 'locale_switch';

    public function __construct(
        private DeckService $deckService,
        private ForumService $forumService,
        private SrsService $srsService,
        AuthService $authService,
        CsrfService $csrfService,
        ?TranslationService $translator = null,
    ) {
        parent::__construct($authService, $csrfService, $translator);
    }

    public function index(): void
    {
        $currentUser = $this->getCurrentUser();
        $dashboardData = $this->deckService->getRecentDashboardDecks(6, $currentUser);
        $decks = $dashboardData['decks'];
        $dueCounts = $this->srsService->getDueCountsForDecks($currentUser, $decks);

        $this->render('home', [
            'pageTitle' => $this->t('home.page_title'),
            'recentDecks' => $decks,
            'cardCounts' => $dashboardData['cardCounts'],
            'dueCounts' => $dueCounts,
            'recentThreads' => $this->forumService->getRecentThreads(3),
        ]);
    }

    public function switchLocale(): void
    {
        $submittedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!($this->csrfService?->validateToken($submittedToken, self::LOCALE_CSRF_KEY) ?? false)) {
            $this->renderForbidden($this->t('error.csrf_invalid'));
            return;
        }

        $requestedLocale = is_string($_POST['locale'] ?? null) ? $_POST['locale'] : '';
        if ($this->translator()->isAllowed($requestedLocale)) {
            $this->translator()->setLocale($requestedLocale);
        }

        $returnTo = is_string($_POST['return_to'] ?? null) ? trim($_POST['return_to']) : '/';
        $isSafeRelative = $returnTo !== ''
            && str_starts_with($returnTo, '/')
            && !str_starts_with($returnTo, '//')
            && !str_contains($returnTo, "\r")
            && !str_contains($returnTo, "\n")
            && !str_contains($returnTo, "\0");

        $this->redirect($isSafeRelative ? $returnTo : '/');
    }

    public function notFound(): void
    {
        $this->renderNotFound();
    }
}
