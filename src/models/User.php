<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Domain entity representing an application user account.
 */
final class User
{
    public const string ROLE_USER = 'USER';
    public const string ROLE_ADMIN = 'ADMIN';

    /** @var list<string> */
    public const array ALLOWED_ROLES = [
        self::ROLE_USER,
        self::ROLE_ADMIN,
    ];

    public function __construct(
        private ?int $id,
        private string $name,
        private string $email,
        private string $passwordHash,
        private string $role = self::ROLE_USER,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
        private bool $isBlocked = false,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, isBlocked: bool}
     */
    public function toAdminArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'isBlocked' => $this->isBlocked,
        ];
    }

    public function getInitials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return 'U';
        }

        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
