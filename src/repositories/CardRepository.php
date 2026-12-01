<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\DeckCardCountDTO;
use App\Model\Card;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/**
 * PostgreSQL PDO repository responsible for Card CRUD and aggregated deck counts.
 */
final class CardRepository implements CardRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<Card> */
    public function findByDeckId(int $deckId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, deck_id, front, back, example, created_at, updated_at
             FROM cards
             WHERE deck_id = :deck_id
             ORDER BY created_at ASC, id ASC'
        );
        $statement->execute(['deck_id' => $deckId]);

        return $this->mapRowsToCards($statement->fetchAll());
    }

    public function find(int $id): ?Card
    {
        $statement = $this->database->prepare(
            'SELECT id, deck_id, front, back, example, created_at, updated_at
             FROM cards
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToCard($row);
    }

    public function save(Card $card): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO cards (deck_id, front, back, example)
             VALUES (:deck_id, :front, :back, :example)
             RETURNING id'
        );
        $statement->execute([
            'deck_id' => $card->getDeckId(),
            'front' => $card->getFront(),
            'back' => $card->getBack(),
            'example' => $card->getExample(),
        ]);

        $card->setId((int) $statement->fetchColumn());
    }

    public function update(Card $card): void
    {
        if ($card->getId() === null) {
            throw new InvalidArgumentException('Nie można zaktualizować fiszki bez identyfikatora.');
        }

        $statement = $this->database->prepare(
            'UPDATE cards
             SET front = :front,
                 back = :back,
                 example = :example,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deck_id = :deck_id'
        );
        $statement->execute([
            'id' => $card->getId(),
            'deck_id' => $card->getDeckId(),
            'front' => $card->getFront(),
            'back' => $card->getBack(),
            'example' => $card->getExample(),
        ]);
    }

    public function deleteByIdAndDeckId(int $id, int $deckId): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM cards
             WHERE id = :id AND deck_id = :deck_id'
        );
        $statement->execute([
            'id' => $id,
            'deck_id' => $deckId,
        ]);
    }

    /**
     * @param list<int> $deckIds
     * @return array<int, int>
     */
    public function countByDeckIds(array $deckIds): array
    {
        $uniqueIds = array_values(array_unique($deckIds));
        if ($uniqueIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($uniqueIds), '?'));
        $statement = $this->database->prepare(
            "SELECT deck_id, COUNT(*)::int AS cards_count
             FROM cards
             WHERE deck_id IN ($placeholders)
             GROUP BY deck_id"
        );
        $statement->execute($uniqueIds);

        /** @var list<DeckCardCountDTO> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_CLASS, DeckCardCountDTO::class);

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row->deck_id] = $row->cards_count;
        }

        return $counts;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Card>
     */
    private function mapRowsToCards(array $rows): array
    {
        return array_map($this->mapRowToCard(...), $rows);
    }

    /** @param array<string, mixed> $row */
    private function mapRowToCard(array $row): Card
    {
        return new Card(
            (int) $row['id'],
            (int) $row['deck_id'],
            (string) $row['front'],
            (string) $row['back'],
            $row['example'] === null ? null : (string) $row['example'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
