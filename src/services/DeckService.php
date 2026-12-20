<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\DeckFormDTO;
use App\Exception\ValidationException;
use App\Model\Card;
use App\Model\Deck;
use App\Model\User;
use App\Repository\CardRepositoryInterface;
use App\Repository\DeckRepositoryInterface;
use App\ValueObject\CardContent;
use App\ValueObject\DeckMetadata;
use PDO;
use Throwable;

/**
 * Coordinates deck and flashcard domain validation, queries, and transactional persistence.
 */
final class DeckService
{
    /** @var list<string> */
    public const array ALLOWED_SORTS = [
        'newest',
        'alphabetical',
        'cards_desc',
    ];

    public function __construct(
        private PDO $database,
        private DeckRepositoryInterface $deckRepository,
        private CardRepositoryInterface $cardRepository,
        private CoverUploadService $coverUploadService,
    ) {
    }

    /**
     * @return array{decks: list<Deck>, cardCounts: array<int, int>}
     */
    public function getCatalogDecks(?User $user = null): array
    {
        $decks = $this->deckRepository->findCatalogForUser($user);

        return [
            'decks' => $decks,
            'cardCounts' => $this->loadCardCounts($decks),
        ];
    }

    /**
     * @return array{decks: list<Deck>, cardCounts: array<int, int>}
     */
    public function searchCatalogDecks(
        ?User $user,
        string $query = '',
        ?string $language = null,
        ?string $cefrLevel = null,
        string $sort = 'newest',
    ): array {
        $normalizedQuery = trim($query);

        $trimmedLang = $language !== null ? trim($language) : '';
        $normalizedLang = array_key_exists($trimmedLang, Deck::ALLOWED_LANGUAGES) ? $trimmedLang : null;

        $trimmedLevel = $cefrLevel !== null ? strtoupper(trim($cefrLevel)) : '';
        $normalizedLevel = in_array($trimmedLevel, Deck::ALLOWED_CEFR_LEVELS, true) ? $trimmedLevel : null;

        $trimmedSort = trim($sort);
        $normalizedSort = in_array($trimmedSort, self::ALLOWED_SORTS, true) ? $trimmedSort : 'newest';

        $decks = $this->deckRepository->findCatalogFiltered(
            $user,
            $normalizedQuery,
            $normalizedLang,
            $normalizedLevel,
            $normalizedSort,
        );

        return [
            'decks' => $decks,
            'cardCounts' => $this->loadCardCounts($decks),
        ];
    }

    /**
     * @return array{decks: list<Deck>, cardCounts: array<int, int>}
     */
    public function getRecentDashboardDecks(int $limit = 6, ?User $user = null): array
    {
        $decks = $user !== null && $user->getId() !== null
            ? $this->deckRepository->findRecentByUserId((int) $user->getId(), $limit)
            : $this->deckRepository->findRecentPublished($limit);

        return [
            'decks' => $decks,
            'cardCounts' => $this->loadCardCounts($decks),
        ];
    }

    /**
     * @return array{deck: Deck, cards: list<Card>}|null
     */
    public function getDeckWithCards(int $id): ?array
    {
        $deck = $this->deckRepository->find($id);
        if ($deck === null) {
            return null;
        }

        return [
            'deck' => $deck,
            'cards' => $this->cardRepository->findByDeckId($id),
        ];
    }

    /**
     * Validates and persists a new deck along with its submitted cards in one transaction.
     *
     * @param array<string, mixed>|null $coverFile
     */
    public function createDeck(DeckFormDTO $dto, User $owner, ?array $coverFile = null): Deck
    {
        $validated = $this->validateDeckForm($dto);
        $metadata = $validated['metadata'];
        $ownerId = (int) $owner->getId();
        $newCoverPath = $this->coverUploadService->handleUpload($coverFile);

        try {
            /** @var Deck */
            return $this->runInTransaction(function () use ($ownerId, $metadata, $validated, $newCoverPath): Deck {
                $deck = new Deck(
                    null,
                    $ownerId,
                    $metadata->title,
                    $metadata->description,
                    $metadata->language,
                    $metadata->cefrLevel,
                    $metadata->status,
                    null,
                    null,
                    $newCoverPath,
                );
                $this->deckRepository->save($deck);

                $deckId = (int) $deck->getId();
                foreach ($validated['cards'] as $cardData) {
                    $content = $cardData['content'];
                    $card = new Card(
                        null,
                        $deckId,
                        $content->front,
                        $content->back,
                        $content->example,
                    );
                    $this->cardRepository->save($card);
                }

                return $deck;
            });
        } catch (Throwable $exception) {
            $this->coverUploadService->delete($newCoverPath);
            throw $exception;
        }
    }

    /**
     * Validates and updates an existing deck and its cards atomically.
     *
     * @param array<string, mixed>|null $coverFile
     */
    public function updateDeck(int $deckId, DeckFormDTO $dto, ?array $coverFile = null): ?Deck
    {
        $deck = $this->deckRepository->find($deckId);
        if ($deck === null) {
            return null;
        }

        $previousCoverPath = $deck->getCoverPath();
        $validated = $this->validateDeckForm($dto);
        $uploadedCoverPath = $this->coverUploadService->handleUpload($coverFile);

        if ($uploadedCoverPath !== null) {
            $nextCoverPath = $uploadedCoverPath;
        } elseif ($dto->removeCover) {
            $nextCoverPath = null;
        } else {
            $nextCoverPath = $previousCoverPath;
        }

        $deck->applyMetadata($validated['metadata']);
        $deck->setCoverPath($nextCoverPath);

        try {
            /** @var Deck $savedDeck */
            $savedDeck = $this->runInTransaction(function () use ($deck, $deckId, $validated): Deck {
                $this->deckRepository->update($deck);

                foreach ($validated['deleteIds'] as $deleteId) {
                    $this->cardRepository->deleteByIdAndDeckId($deleteId, $deckId);
                }

                foreach ($validated['cards'] as $cardData) {
                    $content = $cardData['content'];
                    $cardId = $cardData['id'];

                    if ($cardId !== null) {
                        $card = new Card(
                            $cardId,
                            $deckId,
                            $content->front,
                            $content->back,
                            $content->example,
                        );
                        $this->cardRepository->update($card);
                        continue;
                    }

                    $card = new Card(
                        null,
                        $deckId,
                        $content->front,
                        $content->back,
                        $content->example,
                    );
                    $this->cardRepository->save($card);
                }

                return $deck;
            });
        } catch (Throwable $exception) {
            $this->coverUploadService->delete($uploadedCoverPath);
            throw $exception;
        }

        if ($previousCoverPath !== null && $previousCoverPath !== $nextCoverPath) {
            $this->coverUploadService->delete($previousCoverPath);
        }

        return $savedDeck;
    }

    public function deleteDeck(int $deckId): bool
    {
        $deck = $this->deckRepository->find($deckId);
        if ($deck === null) {
            return false;
        }

        $coverPath = $deck->getCoverPath();
        $this->deckRepository->delete($deckId);
        $this->coverUploadService->delete($coverPath);

        return true;
    }

    /**
     * @param list<Deck> $decks
     * @return array<int, int>
     */
    private function loadCardCounts(array $decks): array
    {
        $deckIds = [];
        foreach ($decks as $deck) {
            $id = $deck->getId();
            if ($id !== null) {
                $deckIds[] = $id;
            }
        }

        return $this->cardRepository->countByDeckIds($deckIds);
    }

    /**
     * @return array{
     *     metadata: DeckMetadata,
     *     cards: list<array{id: ?int, content: CardContent}>,
     *     deleteIds: list<int>
     * }
     */
    private function validateDeckForm(DeckFormDTO $dto): array
    {
        $errors = [];
        $metadata = null;

        try {
            $metadata = new DeckMetadata(
                $dto->title,
                $dto->description,
                $dto->language,
                $dto->cefrLevel,
                $dto->status,
            );
        } catch (ValidationException $exception) {
            $errors = array_merge($errors, $exception->getErrors());
        }

        $validatedCards = [];
        $deleteIds = [];

        foreach ($dto->cards as $index => $cardDto) {
            if ($cardDto->delete) {
                if ($cardDto->id !== null) {
                    $deleteIds[] = $cardDto->id;
                }
                continue;
            }

            $isCompletelyBlank = trim($cardDto->front) === ''
                && trim($cardDto->back) === ''
                && trim($cardDto->example) === '';

            if ($isCompletelyBlank && $cardDto->id === null) {
                continue;
            }

            try {
                $content = new CardContent(
                    $cardDto->front,
                    $cardDto->back,
                    $cardDto->example,
                );
                $validatedCards[] = [
                    'id' => $cardDto->id,
                    'content' => $content,
                ];
            } catch (ValidationException $exception) {
                $rowNumber = $index + 1;
                foreach ($exception->getErrors() as $cardError) {
                    $errors[] = sprintf('Karta #%d: %s', $rowNumber, $cardError);
                }
            }
        }

        if ($errors !== [] || $metadata === null) {
            throw new ValidationException($errors);
        }

        return [
            'metadata' => $metadata,
            'cards' => $validatedCards,
            'deleteIds' => $deleteIds,
        ];
    }

    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    private function runInTransaction(callable $operation): mixed
    {
        $this->database->beginTransaction();

        try {
            $result = $operation();
            $this->database->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
