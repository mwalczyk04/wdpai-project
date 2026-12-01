<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DeckService;

/**
 * Handles the home dashboard and fallback 404 view.
 */
final class DefaultController extends AppController
{
    public function __construct(private DeckService $deckService)
    {
    }

    public function index(): void
    {
        $dashboardData = $this->deckService->getRecentDashboardDecks(6);

        $this->render('home', [
            'pageTitle' => 'VocabHub — Pulpit',
            'userName' => 'Michał',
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
