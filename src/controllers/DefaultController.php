<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\ForumService;

/**
 * Handles the home dashboard and fallback 404 view.
 */
final class DefaultController extends AppController
{
    public function __construct(
        private DeckService $deckService,
        private ForumService $forumService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): void
    {
        $currentUser = $this->getCurrentUser();
        $dashboardData = $this->deckService->getRecentDashboardDecks(6, $currentUser);

        $this->render('home', [
            'pageTitle' => 'VocabHub — Pulpit',
            'recentDecks' => $dashboardData['decks'],
            'cardCounts' => $dashboardData['cardCounts'],
            'recentThreads' => $this->forumService->getRecentThreads(3),
        ]);
    }

    public function notFound(): void
    {
        $this->renderNotFound();
    }
}
