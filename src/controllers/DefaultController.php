<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;

/**
 * Handles the home dashboard and fallback 404 view.
 */
final class DefaultController extends AppController
{
    public function __construct(
        private DeckService $deckService,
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
            'dueCardsCount' => 15,
            'recentDecks' => $dashboardData['decks'],
            'cardCounts' => $dashboardData['cardCounts'],
        ]);
    }

    public function notFound(): void
    {
        $this->renderNotFound();
    }
}
