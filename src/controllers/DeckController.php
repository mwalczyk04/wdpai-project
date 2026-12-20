<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CardInputDTO;
use App\Dto\DeckFormDTO;
use App\Exception\ValidationException;
use App\Model\Card;
use App\Model\Deck;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\SrsService;
use PDOException;
use RuntimeException;

/**
 * Handles HTTP requests for deck catalog, details, creation, editing, and deletion.
 */
final class DeckController extends AppController
{
    private const string CREATE_CSRF_KEY = 'deck_create';
    private const string EDIT_CSRF_KEY = 'deck_edit';
    private const string DELETE_CSRF_KEY = 'deck_delete';

    public function __construct(
        private DeckService $deckService,
        private SrsService $srsService,
        AuthService $authService,
        CsrfService $csrfService,
    ) {
        parent::__construct($authService, $csrfService);
    }

    public function index(): void
    {
        $this->renderDecksList();
    }

    public function show(int $id): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się, aby rozpocząć naukę tej talii.');
        if ($user === null) {
            return;
        }

        $deckData = $this->deckService->getDeckWithCards($id);
        if ($deckData === null) {
            $this->renderNotFound();
            return;
        }

        $deck = $deckData['deck'];
        if (!$deck->canBeViewedBy($user)) {
            $this->renderForbidden('Ta talia nie jest publiczna i nie masz do niej dostępu.');
            return;
        }

        $cards = $deckData['cards'];
        $progressByCardId = $this->srsService->getDeckProgressForUser($user, $id);
        $dueCardsCount = 0;

        foreach ($cards as $card) {
            $cardId = (int) $card->getId();
            $progress = $progressByCardId[$cardId] ?? null;
            if ($progress === null || $progress->isDue()) {
                $dueCardsCount += 1;
            }
        }

        $nextReviewLabel = $dueCardsCount === 0
            ? SrsService::formatNextReviewLabel($this->srsService->findNearestNextReview($cards, $progressByCardId))
            : null;

        $this->render('deck', [
            'pageTitle' => $deck->getTitle() . ' — Szczegóły talii',
            'deck' => $deck,
            'cards' => $cards,
            'progressByCardId' => $progressByCardId,
            'dueCardsCount' => $dueCardsCount,
            'nextReviewLabel' => $nextReviewLabel,
            'reviewCsrfToken' => $this->csrfService?->getToken(StudyApiController::STUDY_REVIEW_CSRF_KEY) ?? '',
            'canManage' => $deck->canBeManagedBy($user),
            'styles' => ['/css/study.css'],
            'scripts' => ['/js/study.js', '/js/match-game.js'],
        ]);
    }

    public function create(): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się, aby utworzyć nową talię.');
        if ($user === null) {
            return;
        }

        $formConfig = $this->buildCreateFormConfig();

        if (!$this->isPost()) {
            $this->renderDeckForm($formConfig);
            return;
        }

        $dto = $this->extractDeckFormDto($_POST);
        $old = $this->dtoToOldFormData($dto);
        $coverFile = is_array($_FILES['cover'] ?? null) ? $_FILES['cover'] : null;

        if (!$this->hasValidCsrf($formConfig['csrfKey'])) {
            http_response_code(403);
            $this->renderDeckForm(
                $formConfig,
                ['Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież formularz i spróbuj ponownie.'],
                $old,
            );
            return;
        }

        try {
            $this->deckService->createDeck($dto, $user, $coverFile);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderDeckForm($formConfig, $exception->getErrors(), $old);
            return;
        } catch (RuntimeException $exception) {
            error_log('Deck cover upload error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderDeckForm(
                $formConfig,
                ['Nie udało się zapisać okładki talii. Spróbuj ponownie.'],
                $old,
            );
            return;
        } catch (PDOException $exception) {
            error_log('Deck create error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderDeckForm(
                $formConfig,
                ['Nie udało się zapisać talii w bazie danych. Spróbuj ponownie.'],
                $old,
            );
            return;
        }

        $this->redirect('/decks');
    }

    public function edit(int $id): void
    {
        $user = $this->requireAuthenticatedUser('Zaloguj się, aby edytować talię.');
        if ($user === null) {
            return;
        }

        $deckData = $this->deckService->getDeckWithCards($id);
        if ($deckData === null) {
            $this->renderNotFound();
            return;
        }

        $deck = $deckData['deck'];
        if (!$deck->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do edycji tej talii.');
            return;
        }

        $formConfig = $this->buildEditFormConfig($deck);

        if (!$this->isPost()) {
            $this->renderDeckForm($formConfig, old: $this->extractDeckOldData($deck, $deckData['cards']));
            return;
        }

        $dto = $this->extractDeckFormDto($_POST);
        $old = $this->dtoToOldFormData($dto, $deck->getCoverPath());
        $coverFile = is_array($_FILES['cover'] ?? null) ? $_FILES['cover'] : null;

        if (!$this->hasValidCsrf($formConfig['csrfKey'])) {
            http_response_code(403);
            $this->renderDeckForm(
                $formConfig,
                ['Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież formularz i spróbuj ponownie.'],
                $old,
            );
            return;
        }

        try {
            $updated = $this->deckService->updateDeck($id, $dto, $coverFile);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderDeckForm($formConfig, $exception->getErrors(), $old);
            return;
        } catch (RuntimeException $exception) {
            error_log('Deck cover upload error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderDeckForm(
                $formConfig,
                ['Nie udało się zapisać okładki talii. Spróbuj ponownie.'],
                $old,
            );
            return;
        } catch (PDOException $exception) {
            error_log('Deck update error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderDeckForm(
                $formConfig,
                ['Nie udało się zapisać talii w bazie danych. Spróbuj ponownie.'],
                $old,
            );
            return;
        }

        if ($updated === null) {
            $this->renderNotFound();
            return;
        }

        $this->redirect('/decks/' . $id);
    }

    public function delete(int $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!$this->hasValidCsrf(self::DELETE_CSRF_KEY)) {
            http_response_code(403);
            $deckData = $this->deckService->getDeckWithCards($id);
            $csrfMessage = 'Nieprawidłowy lub wygasły token bezpieczeństwa (CSRF). Odśwież formularz i spróbuj ponownie.';

            if ($deckData !== null && $deckData['deck']->canBeManagedBy($user)) {
                $deck = $deckData['deck'];
                $this->renderDeckForm(
                    $this->buildEditFormConfig($deck),
                    [$csrfMessage],
                    $this->extractDeckOldData($deck, $deckData['cards']),
                );
            } else {
                $this->renderForbidden($csrfMessage);
            }
            return;
        }

        $deckData = $this->deckService->getDeckWithCards($id);
        if ($deckData === null) {
            $this->renderNotFound();
            return;
        }

        if (!$deckData['deck']->canBeManagedBy($user)) {
            $this->renderForbidden('Nie masz uprawnień do usunięcia tej talii.');
            return;
        }

        try {
            $this->deckService->deleteDeck($id);
        } catch (PDOException $exception) {
            error_log('Deck delete error: ' . $exception->getMessage());
            http_response_code(500);
            $deck = $deckData['deck'];
            $this->renderDeckForm(
                $this->buildEditFormConfig($deck),
                ['Nie udało się usunąć talii z bazy danych. Spróbuj ponownie.'],
                $this->extractDeckOldData($deck, $deckData['cards']),
            );
            return;
        }

        $this->redirect('/decks');
    }

    /**
     * @return array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string}
     */
    private function buildCreateFormConfig(): array
    {
        return [
            'pageTitle' => 'Nowa talia',
            'formHeading' => 'Utwórz nową talię',
            'formAction' => '/decks/create',
            'cancelUrl' => '/decks',
            'submitLabel' => 'Zapisz talię',
            'csrfKey' => self::CREATE_CSRF_KEY,
            'deleteAction' => null,
        ];
    }

    /**
     * @return array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string}
     */
    private function buildEditFormConfig(Deck $deck): array
    {
        $deckId = (int) $deck->getId();

        return [
            'pageTitle' => 'Edytuj talię: ' . $deck->getTitle(),
            'formHeading' => 'Edytuj talię',
            'formAction' => '/decks/' . $deckId . '/edit',
            'cancelUrl' => '/decks/' . $deckId,
            'submitLabel' => 'Zapisz zmiany',
            'csrfKey' => self::EDIT_CSRF_KEY,
            'deleteAction' => '/decks/' . $deckId . '/delete',
        ];
    }

    /**
     * @param list<Card> $cards
     * @return array{
     *     title: string,
     *     description: string,
     *     language: string,
     *     cefr_level: string,
     *     status: string,
     *     cover_path: ?string,
     *     remove_cover: bool,
     *     cards: list<array{id: ?int, front: string, back: string, example: string, delete: bool}>
     * }
     */
    private function extractDeckOldData(Deck $deck, array $cards): array
    {
        $cardRows = array_map(
            static fn (Card $card): array => [
                'id' => $card->getId(),
                'front' => $card->getFront(),
                'back' => $card->getBack(),
                'example' => $card->getExample() ?? '',
                'delete' => false,
            ],
            $cards,
        );

        return [
            'title' => $deck->getTitle(),
            'description' => $deck->getDescription() ?? '',
            'language' => $deck->getLanguage(),
            'cefr_level' => $deck->getCefrLevel(),
            'status' => $deck->getStatus(),
            'cover_path' => $deck->getCoverPath(),
            'remove_cover' => false,
            'cards' => $cardRows,
        ];
    }

    /**
     * @param list<string> $errors
     */
    private function renderDecksList(array $errors = []): void
    {
        $currentUser = $this->getCurrentUser();
        $catalogData = $this->deckService->getCatalogDecks($currentUser);

        $this->render('decks', [
            'pageTitle' => 'Lista talii',
            'decks' => $catalogData['decks'],
            'cardCounts' => $catalogData['cardCounts'],
            'dueCounts' => $this->srsService->getDueCountsForDecks($currentUser, $catalogData['decks']),
            'errors' => $errors,
            'scripts' => ['/js/decks-catalog.js'],
        ]);
    }

    private function hasValidCsrf(string $csrfKey): bool
    {
        $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
            ? $_POST['csrf_token']
            : null;

        return $this->csrfService?->validateToken($submittedToken, $csrfKey) ?? false;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function extractDeckFormDto(array $input): DeckFormDTO
    {
        $rawCards = is_array($input['cards'] ?? null) ? $input['cards'] : [];
        $cards = [];

        foreach ($rawCards as $row) {
            if (!is_array($row)) {
                continue;
            }

            $rawId = $row['id'] ?? null;
            $cardId = is_scalar($rawId) && ctype_digit((string) $rawId) && (int) $rawId > 0
                ? (int) $rawId
                : null;

            $cards[] = new CardInputDTO(
                $cardId,
                (string) ($row['front'] ?? ''),
                (string) ($row['back'] ?? ''),
                (string) ($row['example'] ?? ''),
                !empty($row['delete']),
            );
        }

        return new DeckFormDTO(
            (string) ($input['title'] ?? ''),
            (string) ($input['description'] ?? ''),
            (string) ($input['language'] ?? 'en'),
            (string) ($input['cefr_level'] ?? 'A1'),
            (string) ($input['status'] ?? 'published'),
            $cards,
            !empty($input['remove_cover']),
        );
    }

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     language: string,
     *     cefr_level: string,
     *     status: string,
     *     cover_path: ?string,
     *     remove_cover: bool,
     *     cards: list<array{id: ?int, front: string, back: string, example: string, delete: bool}>
     * }
     */
    private function dtoToOldFormData(DeckFormDTO $dto, ?string $coverPath = null): array
    {
        return [
            'title' => $dto->title,
            'description' => $dto->description,
            'language' => $dto->language,
            'cefr_level' => $dto->cefrLevel,
            'status' => $dto->status,
            'cover_path' => $coverPath,
            'remove_cover' => $dto->removeCover,
            'cards' => array_map(
                static fn (CardInputDTO $card): array => [
                    'id' => $card->id,
                    'front' => $card->front,
                    'back' => $card->back,
                    'example' => $card->example,
                    'delete' => $card->delete,
                ],
                $dto->cards,
            ),
        ];
    }

    /**
     * @param array{pageTitle: string, formHeading: string, formAction: string, cancelUrl: string, submitLabel: string, csrfKey: string, deleteAction: ?string} $formConfig
     * @param list<string> $errors
     * @param array{
     *     title?: string,
     *     description?: string,
     *     language?: string,
     *     cefr_level?: string,
     *     status?: string,
     *     cover_path?: ?string,
     *     remove_cover?: bool,
     *     cards?: list<array{id: ?int, front: string, back: string, example: string, delete: bool}>
     * } $old
     */
    private function renderDeckForm(array $formConfig, array $errors = [], array $old = []): void
    {
        $defaults = [
            'title' => '',
            'description' => '',
            'language' => 'en',
            'cefr_level' => 'A1',
            'status' => 'published',
            'cover_path' => null,
            'remove_cover' => false,
            'cards' => [],
        ];

        $this->render('deck-form', [
            'pageTitle' => $formConfig['pageTitle'],
            'formHeading' => $formConfig['formHeading'],
            'formAction' => $formConfig['formAction'],
            'cancelUrl' => $formConfig['cancelUrl'],
            'submitLabel' => $formConfig['submitLabel'],
            'deleteAction' => $formConfig['deleteAction'],
            'deleteCsrfToken' => $formConfig['deleteAction'] !== null
                ? ($this->csrfService?->getToken(self::DELETE_CSRF_KEY) ?? '')
                : null,
            'styles' => ['/css/deck-create.css'],
            'scripts' => ['/js/deck-form.js'],
            'csrfToken' => $this->csrfService?->getToken($formConfig['csrfKey']) ?? '',
            'errors' => $errors,
            'old' => array_merge($defaults, $old),
            'languages' => Deck::ALLOWED_LANGUAGES,
            'cefrLevels' => Deck::ALLOWED_CEFR_LEVELS,
            'statuses' => Deck::ALLOWED_STATUSES,
        ]);
    }
}
