<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

/**
 * Persistence contract for User accounts.
 */
interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /** @return list<User> */
    public function findAll(): array;

    public function save(User $user): void;

    public function setBlocked(int $id, bool $isBlocked): bool;

    public function markReminderSentOn(int $userId, string $date): void;

    public function delete(int $id): bool;
}
