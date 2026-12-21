<?php

declare(strict_types=1);

namespace Tests;

use App\Exception\TooManyRequestsException;
use App\Exception\ValidationException;
use App\Model\User;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\AuthService;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];
    private int $nextId = 1;

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        $normalized = mb_strtolower(trim($email));
        foreach ($this->users as $user) {
            if (mb_strtolower($user->getEmail()) === $normalized) {
                return $user;
            }
        }

        return null;
    }

    public function findAll(): array
    {
        return array_values($this->users);
    }

    public function save(User $user): void
    {
        $id = $this->nextId++;
        $user->setId($id);
        $this->users[$id] = $user;
    }

    public function setBlocked(int $id, bool $isBlocked): bool
    {
        if (!isset($this->users[$id])) {
            return false;
        }

        $existing = $this->users[$id];
        $this->users[$id] = new User(
            $existing->getId(),
            $existing->getName(),
            $existing->getEmail(),
            $existing->getPasswordHash(),
            $existing->getRole(),
            $existing->getCreatedAt(),
            $existing->getUpdatedAt(),
            $isBlocked,
        );
        return true;
    }

    public function markReminderSentOn(int $userId, string $date): void
    {
    }

    public function delete(int $id): bool
    {
        if (!isset($this->users[$id])) {
            return false;
        }

        unset($this->users[$id]);
        return true;
    }
}

final class InMemoryLoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    /** @var list<array{email: string, ip: string}> */
    private array $failures = [];

    public function countRecentFailures(string $email, string $ipAddress, int $windowSeconds): array
    {
        $count = 0;
        $normalized = mb_strtolower(trim($email));
        foreach ($this->failures as $failure) {
            if ($failure['email'] === $normalized && $failure['ip'] === $ipAddress) {
                $count += 1;
            }
        }

        return [
            'count' => $count,
            'retryAfterSeconds' => $count > 0 ? $windowSeconds : 0,
        ];
    }

    public function countRecentFailuresByIp(string $ipAddress, int $windowSeconds): array
    {
        $count = 0;
        foreach ($this->failures as $failure) {
            if ($failure['ip'] === $ipAddress) {
                $count += 1;
            }
        }

        return [
            'count' => $count,
            'retryAfterSeconds' => $count > 0 ? $windowSeconds : 0,
        ];
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $this->failures[] = [
            'email' => mb_strtolower(trim($email)),
            'ip' => $ipAddress,
        ];
    }

    public function clearFailures(string $email, string $ipAddress): void
    {
        $normalized = mb_strtolower(trim($email));
        $this->failures = array_values(array_filter(
            $this->failures,
            static fn (array $f): bool => !($f['email'] === $normalized && $f['ip'] === $ipAddress),
        ));
    }

    public function deleteOlderThan(int $maxAgeSeconds): int
    {
        return 0;
    }
}

final class AuthServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryLoginAttemptRepository $attempts;
    private AuthService $auth;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->users = new InMemoryUserRepository();
        $this->attempts = new InMemoryLoginAttemptRepository();
        $this->auth = new AuthService($this->users, $this->attempts);
    }

    public function testRegisterValidatesPasswordPolicy(): void
    {
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->register('Jan', 'jan@example.com', 'Ab1', 'Ab1'),
            'Short password must be rejected.',
        );
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->register('Jan', 'jan@example.com', str_repeat('a', 72) . '1', str_repeat('a', 72) . '1'),
            'Password over 72 chars must be rejected.',
        );
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->register('Jan', 'jan@example.com', 'OnlyLetters', 'OnlyLetters'),
            'Password without digit must be rejected.',
        );
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->register('Jan', 'jan@example.com', '123456789', '123456789'),
            'Password without letter must be rejected.',
        );
        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->register('Jan', 'jan@example.com', 'ValidPass1', 'OtherPass1'),
            'Mismatched passwords must be rejected.',
        );
    }

    public function testRegisterHashesPasswordAndLogsInSuccessfully(): void
    {
        $registered = $this->auth->register('Anna Nowak', 'ANNA@Example.com', 'Secret123', 'Secret123');

        $this->assertSame('anna@example.com', $registered->getEmail());
        $this->assertSame(User::ROLE_USER, $registered->getRole());
        $this->assertTrue($registered->getPasswordHash() !== 'Secret123');
        $this->assertTrue(password_verify('Secret123', $registered->getPasswordHash()));

        $loggedIn = $this->auth->login('anna@example.com', 'Secret123', '127.0.0.1');
        $this->assertNotNull($loggedIn);
        $this->assertSame($registered->getId(), $_SESSION['user_id'] ?? null);
        $this->assertSame(User::ROLE_USER, $_SESSION['user_role'] ?? null);
    }

    public function testBlockedUserCannotLogIn(): void
    {
        $user = $this->auth->register('Blocked', 'blocked@example.com', 'Secret123', 'Secret123');
        $this->users->setBlocked((int) $user->getId(), true);

        $this->assertThrows(
            ValidationException::class,
            fn () => $this->auth->login('blocked@example.com', 'Secret123', '127.0.0.1'),
        );
    }

    public function testRateLimitingBlocksAfterMaxFailedAttempts(): void
    {
        $this->auth->register('Rate', 'rate@example.com', 'Secret123', 'Secret123');

        for ($i = 1; $i < AuthService::MAX_FAILED_ATTEMPTS; $i++) {
            $result = $this->auth->login('rate@example.com', 'WrongPass' . $i, '10.0.0.1');
            $this->assertNull($result);
        }

        $exception = $this->assertThrows(
            TooManyRequestsException::class,
            fn () => $this->auth->login('rate@example.com', 'WrongPassFinal', '10.0.0.1'),
        );

        /** @var TooManyRequestsException $exception */
        $this->assertTrue($exception->getRetryAfterSeconds() > 0);
    }
}
