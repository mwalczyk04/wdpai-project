<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Deck;
use App\Model\User;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/**
 * PostgreSQL PDO repository responsible for Deck CRUD operations and visibility queries.
 */
final class DeckRepository implements DeckRepositoryInterface
{
    private const string DECK_COLUMNS = 'id, user_id, title, description, language, cefr_level, status, created_at, updated_at';

    public function __construct(private PDO $database)
    {
    }

    /** @return list<Deck> */
    public function findAll(): array
    {
        $statement = $this->database->query(
            'SELECT ' . self::DECK_COLUMNS . '
             FROM decks
             ORDER BY created_at DESC, id DESC'
        );

        return $this->mapRowsToDecks($statement->fetchAll());
    }

    /** @return list<Deck> */
    public function findCatalogForUser(?User $user): array
    {
        if ($user !== null && $user->isAdmin()) {
            return $this->findAll();
        }

        if ($user !== null && $user->getId() !== null) {
            $statement = $this->database->prepare(
                'SELECT ' . self::DECK_COLUMNS . "
                 FROM decks
                 WHERE status = 'published'
                    OR (user_id = :user_id AND status = 'draft')
                 ORDER BY created_at DESC, id DESC"
            );
            $statement->execute(['user_id' => (int) $user->getId()]);

            return $this->mapRowsToDecks($statement->fetchAll());
        }

        $statement = $this->database->query(
            'SELECT ' . self::DECK_COLUMNS . "
             FROM decks
             WHERE status = 'published'
             ORDER BY created_at DESC, id DESC"
        );

        return $this->mapRowsToDecks($statement->fetchAll());
    }

    /** @return list<Deck> */
    public function findRecent(int $limit = 6): array
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::DECK_COLUMNS . '
             FROM decks
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRowsToDecks($statement->fetchAll());
    }

    /** @return list<Deck> */
    public function findRecentPublished(int $limit = 6): array
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::DECK_COLUMNS . "
             FROM decks
             WHERE status = 'published'
             ORDER BY created_at DESC, id DESC
             LIMIT :limit"
        );
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRowsToDecks($statement->fetchAll());
    }

    /** @return list<Deck> */
    public function findRecentByUserId(int $userId, int $limit = 6): array
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::DECK_COLUMNS . '
             FROM decks
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRowsToDecks($statement->fetchAll());
    }

    public function find(int $id): ?Deck
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::DECK_COLUMNS . '
             FROM decks
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToDeck($row);
    }

    public function save(Deck $deck): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO decks (user_id, title, description, language, cefr_level, status)
             VALUES (:user_id, :title, :description, :language, :cefr_level, :status)
             RETURNING id'
        );
        $statement->execute([
            'user_id' => $deck->getUserId(),
            'title' => $deck->getTitle(),
            'description' => $deck->getDescription(),
            'language' => $deck->getLanguage(),
            'cefr_level' => $deck->getCefrLevel(),
            'status' => $deck->getStatus(),
        ]);

        $deck->setId((int) $statement->fetchColumn());
    }

    public function update(Deck $deck): void
    {
        if ($deck->getId() === null) {
            throw new InvalidArgumentException('Nie można zaktualizować talii bez identyfikatora.');
        }

        $statement = $this->database->prepare(
            'UPDATE decks
             SET title = :title,
                 description = :description,
                 language = :language,
                 cefr_level = :cefr_level,
                 status = :status,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $deck->getId(),
            'title' => $deck->getTitle(),
            'description' => $deck->getDescription(),
            'language' => $deck->getLanguage(),
            'cefr_level' => $deck->getCefrLevel(),
            'status' => $deck->getStatus(),
        ]);
    }

    public function delete(int $id): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM decks WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Deck>
     */
    private function mapRowsToDecks(array $rows): array
    {
        return array_map($this->mapRowToDeck(...), $rows);
    }

    /** @param array<string, mixed> $row */
    private function mapRowToDeck(array $row): Deck
    {
        return new Deck(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['title'],
            $row['description'] === null ? null : (string) $row['description'],
            (string) $row['language'],
            (string) $row['cefr_level'],
            (string) $row['status'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
