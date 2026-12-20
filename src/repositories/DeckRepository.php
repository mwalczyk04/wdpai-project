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
    private const string DECK_COLUMNS = 'id, user_id, title, description, language, cefr_level, status, cover_path, created_at, updated_at';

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
        return $this->findCatalogFiltered($user);
    }

    /** @return list<Deck> */
    public function findCatalogFiltered(
        ?User $user,
        string $query = '',
        ?string $language = null,
        ?string $cefrLevel = null,
        string $sort = 'newest',
    ): array {
        $joins = '';
        $where = [];
        $params = [];

        if ($user !== null && $user->isAdmin()) {
            // Admin sees all deck statuses.
        } elseif ($user !== null && $user->getId() !== null) {
            $where[] = "(d.status = 'published' OR (d.user_id = :user_id AND d.status = 'draft'))";
            $params['user_id'] = (int) $user->getId();
        } else {
            $where[] = "d.status = 'published'";
        }

        $trimmedQuery = trim($query);
        if ($trimmedQuery !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedQuery);
            $pattern = '%' . $escaped . '%';
            $where[] = "(d.title ILIKE :search_title ESCAPE '!' OR COALESCE(d.description, '') ILIKE :search_desc ESCAPE '!')";
            $params['search_title'] = $pattern;
            $params['search_desc'] = $pattern;
        }

        if ($language !== null && $language !== '') {
            $where[] = 'd.language = :language';
            $params['language'] = $language;
        }

        if ($cefrLevel !== null && $cefrLevel !== '') {
            $where[] = 'd.cefr_level = :cefr_level';
            $params['cefr_level'] = $cefrLevel;
        }

        if ($sort === 'cards_desc') {
            $joins = ' LEFT JOIN (SELECT deck_id, COUNT(*) AS card_count FROM cards GROUP BY deck_id) cc ON cc.deck_id = d.id';
        }

        $orderBy = match ($sort) {
            'alphabetical' => 'ORDER BY LOWER(d.title) ASC, d.id DESC',
            'cards_desc' => 'ORDER BY COALESCE(cc.card_count, 0) DESC, d.created_at DESC, d.id DESC',
            default => 'ORDER BY d.created_at DESC, d.id DESC',
        };

        $sql = 'SELECT d.id, d.user_id, d.title, d.description, d.language, d.cefr_level, d.status, d.cover_path, d.created_at, d.updated_at
                FROM decks d' . $joins;

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ' . $orderBy;

        $statement = $this->database->prepare($sql);
        $statement->execute($params);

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
            'INSERT INTO decks (user_id, title, description, language, cefr_level, status, cover_path)
             VALUES (:user_id, :title, :description, :language, :cefr_level, :status, :cover_path)
             RETURNING id'
        );
        $statement->execute([
            'user_id' => $deck->getUserId(),
            'title' => $deck->getTitle(),
            'description' => $deck->getDescription(),
            'language' => $deck->getLanguage(),
            'cefr_level' => $deck->getCefrLevel(),
            'status' => $deck->getStatus(),
            'cover_path' => $deck->getCoverPath(),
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
                 cover_path = :cover_path,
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
            'cover_path' => $deck->getCoverPath(),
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
            $row['cover_path'] === null ? null : (string) $row['cover_path'],
        );
    }
}
