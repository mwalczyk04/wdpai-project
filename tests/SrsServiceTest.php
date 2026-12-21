<?php

declare(strict_types=1);

namespace Tests;

use App\Exception\ValidationException;
use App\Model\Card;
use App\Model\CardProgress;
use App\Model\Deck;
use App\Model\User;
use App\Repository\CardProgressRepositoryInterface;
use App\Repository\CardRepositoryInterface;
use App\Repository\DeckRepositoryInterface;
use App\Service\SrsService;
use DateTimeImmutable;

final class InMemoryCardProgressRepository implements CardProgressRepositoryInterface
{
    public function findByUserAndCard(int $userId, int $cardId): ?CardProgress
    {
        return null;
    }

    public function findByUserAndDeck(int $userId, int $deckId): array
    {
        return [];
    }

    public function upsert(CardProgress $progress): void
    {
    }

    public function countDueByUserAndDeckIds(int $userId, array $deckIds): array
    {
        return [];
    }

    public function findUsersWithDueCards(string $todayDate, bool $ignoreSentToday = false): array
    {
        return [];
    }
}

final class InMemoryCardRepository implements CardRepositoryInterface
{
    public function findByDeckId(int $deckId): array
    {
        return [];
    }

    public function find(int $id): ?Card
    {
        return null;
    }

    public function save(Card $card): void
    {
    }

    public function update(Card $card): void
    {
    }

    public function deleteByIdAndDeckId(int $id, int $deckId): void
    {
    }

    public function countByDeckIds(array $deckIds): array
    {
        return [];
    }
}

final class InMemoryDeckRepository implements DeckRepositoryInterface
{
    public function findAll(): array
    {
        return [];
    }

    public function findCatalogForUser(?User $user): array
    {
        return [];
    }

    public function findCatalogFiltered(
        ?User $user,
        string $query = '',
        ?string $language = null,
        ?string $cefrLevel = null,
        string $sort = 'newest',
    ): array {
        return [];
    }

    public function findRecent(int $limit = 6): array
    {
        return [];
    }

    public function findRecentPublished(int $limit = 6): array
    {
        return [];
    }

    public function findRecentByUserId(int $userId, int $limit = 6): array
    {
        return [];
    }

    public function find(int $id): ?Deck
    {
        return null;
    }

    public function save(Deck $deck): void
    {
    }

    public function update(Deck $deck): void
    {
    }

    public function delete(int $id): void
    {
    }
}

final class SrsServiceTest extends TestCase
{
    private SrsService $srsService;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->srsService = new SrsService(
            new InMemoryCardProgressRepository(),
            new InMemoryCardRepository(),
            new InMemoryDeckRepository(),
        );
        $this->now = new DateTimeImmutable('2026-12-21T12:00:00+00:00');
    }

    public function testFirstGoodReviewSchedulesOneDay(): void
    {
        $next = $this->srsService->calculateNextProgress(1, 10, 'good', null, $this->now);

        $this->assertSame(1, $next->getRepetitions());
        $this->assertSame(1, $next->getIntervalDays());
        $this->assertSame(2.50, $next->getEaseFactor());
        $this->assertSame('2026-12-22T12:00:00+00:00', $next->getNextReviewAt()->format(DATE_ATOM));
    }

    public function testSecondGoodReviewSchedulesSixDays(): void
    {
        $current = new CardProgress(1, 10, 1, 1, 2.50, 'good', $this->now, $this->now);
        $next = $this->srsService->calculateNextProgress(1, 10, 'good', $current, $this->now);

        $this->assertSame(2, $next->getRepetitions());
        $this->assertSame(6, $next->getIntervalDays());
        $this->assertSame(2.50, $next->getEaseFactor());
    }

    public function testThirdGoodReviewMultipliesIntervalByEaseFactor(): void
    {
        $current = new CardProgress(1, 10, 2, 6, 2.50, 'good', $this->now, $this->now);
        $next = $this->srsService->calculateNextProgress(1, 10, 'good', $current, $this->now);

        $this->assertSame(3, $next->getRepetitions());
        $this->assertSame(15, $next->getIntervalDays());
    }

    public function testAgainResetsRepetitionsAndClampsMinEaseFactor(): void
    {
        $current = new CardProgress(1, 10, 4, 30, 1.35, 'good', $this->now, $this->now);
        $next = $this->srsService->calculateNextProgress(1, 10, 'again', $current, $this->now);

        $this->assertSame(0, $next->getRepetitions());
        $this->assertSame(0, $next->getIntervalDays());
        $this->assertSame(1.30, $next->getEaseFactor());
        $this->assertSame($this->now->format(DATE_ATOM), $next->getNextReviewAt()->format(DATE_ATOM));
    }

    public function testEasyIncreasesEaseFactorUpToMax(): void
    {
        $current = new CardProgress(1, 10, 2, 10, CardProgress::MAX_EASE_FACTOR - 0.05, 'easy', $this->now, $this->now);
        $next = $this->srsService->calculateNextProgress(1, 10, 'easy', $current, $this->now);

        $this->assertSame(3, $next->getRepetitions());
        $this->assertSame(CardProgress::MAX_EASE_FACTOR, $next->getEaseFactor());
        $this->assertTrue($next->getIntervalDays() > 10);
    }

    public function testInvalidRatingThrowsValidationException(): void
    {
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->srsService->calculateNextProgress(1, 10, 'unknown', null, $this->now),
        );
    }
}
