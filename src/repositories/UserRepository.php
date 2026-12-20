<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use DateTimeImmutable;
use PDO;

/**
 * PostgreSQL PDO repository responsible for User persistence and lookup.
 */
final class UserRepository implements UserRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    public function findById(int $id): ?User
    {
        $statement = $this->database->prepare(
            "SELECT id, name, email, '' AS password_hash, role, is_blocked, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1"
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, name, email, password_hash, role, is_blocked, created_at, updated_at
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    /** @return list<User> */
    public function findAll(): array
    {
        $statement = $this->database->query(
            "SELECT id, name, email, '' AS password_hash, role, is_blocked, created_at, updated_at
             FROM users
             ORDER BY id ASC"
        );

        return array_map($this->mapRowToUser(...), $statement->fetchAll());
    }

    public function save(User $user): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)
             RETURNING id'
        );
        $statement->execute([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role' => $user->getRole(),
        ]);

        $user->setId((int) $statement->fetchColumn());
    }

    public function setBlocked(int $id, bool $isBlocked): bool
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET is_blocked = :is_blocked,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->bindValue('is_blocked', $isBlocked, PDO::PARAM_BOOL);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function markReminderSentOn(int $userId, string $date): void
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET last_reminder_sent_on = CAST(:sent_date AS DATE)
             WHERE id = :id'
        );
        $statement->bindValue('id', $userId, PDO::PARAM_INT);
        $statement->bindValue('sent_date', $date);
        $statement->execute();
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /** @param array<string, mixed> $row */
    private function mapRowToUser(array $row): User
    {
        $isBlocked = $row['is_blocked'] === true
            || $row['is_blocked'] === 't'
            || $row['is_blocked'] === '1'
            || $row['is_blocked'] === 1;

        return new User(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            (string) $row['password_hash'],
            (string) $row['role'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
            $isBlocked,
        );
    }
}
