<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\ForumService;
use App\Service\SrsService;

/**
 * Handles the home dashboard and fallback 404 view.
 */
final class DefaultController extends AppController
{
    public function __construct(
        private DeckService $deckService,
        private ForumService $forumService,
        private SrsService $srsService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): void
    {
        $currentUser = $this->getCurrentUser();
        $dashboardData = $this->deckService->getRecentDashboardDecks(6, $currentUser);
        $decks = $dashboardData['decks'];

        $deckIds = [];
        foreach ($decks as $deck) {
            $id = $deck->getId();
            if ($id !== null) {
                $deckIds[] = (int) $id;
            }
        }

        $dueCounts = $currentUser !== null
            ? $this->srsService->getDueCountsByDeckIds($currentUser, $deckIds)
            : [];

        $this->render('home', [
            'pageTitle' => 'VocabHub — Pulpit',
            'recentDecks' => $decks,
            'cardCounts' => $dashboardData['cardCounts'],
            'dueCounts' => $dueCounts,
            'recentThreads' => $this->forumService->getRecentThreads(3),
        ]);
    }

    public function notFound(): void
    {
        $this->renderNotFound();
    }
}
