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

    public function save(User $user): void;
}
