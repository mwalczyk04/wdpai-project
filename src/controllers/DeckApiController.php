<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Card;
use App\Model\Deck;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\SrsService;
use PDOException;

/**
 * Exposes JSON API endpoints for searching, filtering, and sorting the deck catalog.
 */
final class DeckApiController extends AppController
{
    public function __construct(
        private DeckService $deckService,
        private SrsService $srsService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): never
    {
        $currentUser = $this->getCurrentUser();
        $query = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        $language = is_string($_GET['language'] ?? null) ? $_GET['language'] : null;
        $level = is_string($_GET['level'] ?? null) ? $_GET['level'] : null;
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'newest';

        try {
            $result = $this->deckService->searchCatalogDecks(
                $currentUser,
                $query,
                $language,
                $level,
                $sort,
            );
            $dueCounts = $this->srsService->getDueCountsForDecks($currentUser, $result['decks']);
        } catch (PDOException $exception) {
            error_log('Deck catalog search error: ' . $exception->getMessage());
            $this->json(['error' => 'Nie udało się pobrać listy talii.'], 500);
        }

        $cardCounts = $result['cardCounts'];
        $items = array_map(
            static function (Deck $deck) use ($cardCounts, $dueCounts, $currentUser): array {
                $deckId = (int) $deck->getId();
                $cardsCount = (int) ($cardCounts[$deckId] ?? 0);

                return [
                    'id' => $deckId,
                    'title' => $deck->getTitle(),
                    'shortDescription' => $deck->getShortDescription(),
                    'languageCode' => $deck->getLanguageCode(),
                    'cefrLevel' => $deck->getCefrLevel(),
                    'status' => $deck->getStatus(),
                    'statusLabel' => $deck->getStatusLabel(),
                    'coverPath' => $deck->getCoverPath(),
                    'cardsCount' => $cardsCount,
                    'cardsCountLabel' => Card::formatCount($cardsCount),
                    'dueCount' => $currentUser !== null ? ($dueCounts[$deckId] ?? 0) : null,
                    'url' => '/decks/' . $deckId,
                ];
            },
            $result['decks'],
        );

        $this->json(['data' => $items]);
    }
}
