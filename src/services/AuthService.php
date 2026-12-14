<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ValidationException;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use PDOException;

/**
 * Handles authentication, registration, session lifecycle, and flash messages.
 */
final class AuthService
{
    private ?User $cachedUser = null;
    private bool $userLoaded = false;

    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function getCurrentUser(): ?User
    {
        if ($this->userLoaded) {
            return $this->cachedUser;
        }

        $this->userLoaded = true;

        $rawUserId = $_SESSION['user_id'] ?? null;
        if (!is_int($rawUserId) && !(is_string($rawUserId) && ctype_digit($rawUserId))) {
            return null;
        }

        $userId = (int) $rawUserId;
        if ($userId <= 0) {
            return null;
        }

        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            $this->clearSessionUser();
            return null;
        }

        if ($user->isBlocked()) {
            $this->clearSessionUser();
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
            }
            $this->setFlash('auth_notice', 'Twoje konto zostało zablokowane.');
            return null;
        }

        $this->cachedUser = $user;

        return $user;
    }

    public function isLoggedIn(): bool
    {
        return $this->getCurrentUser() !== null;
    }

    public function login(string $email, string $password): ?User
    {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($normalizedEmail === '' || $password === '') {
            return null;
        }

        $user = $this->userRepository->findByEmail($normalizedEmail);
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            return null;
        }

        if ($user->isBlocked()) {
            throw new ValidationException(['Konto jest zablokowane.']);
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = (int) $user->getId();
        $_SESSION['user_email'] = $user->getEmail();
        $_SESSION['user_name'] = $user->getName();
        $_SESSION['user_role'] = $user->getRole();
        $_SESSION['logged_in_at'] = time();

        $this->cachedUser = $user;
        $this->userLoaded = true;

        return $user;
    }

    public function register(
        string $name,
        string $email,
        string $password,
        string $confirmPassword,
    ): User {
        $trimmedName = trim($name);
        $normalizedEmail = mb_strtolower(trim($email));
        $errors = [];

        if ($trimmedName === '') {
            $errors[] = 'Podaj imię lub nick.';
        } elseif (mb_strlen($trimmedName) > 100) {
            $errors[] = 'Imię lub nick może mieć maksymalnie 100 znaków.';
        }

        $isEmailValid = filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) !== false
            && mb_strlen($normalizedEmail) <= 255;

        if (!$isEmailValid) {
            $errors[] = 'Podaj poprawny adres e-mail.';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'Hasło musi mieć co najmniej 8 znaków.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Hasła nie są takie same.';
        }

        if ($isEmailValid && $this->userRepository->findByEmail($normalizedEmail) !== null) {
            $errors[] = 'Konto dla tego adresu e-mail już istnieje.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $user = new User(
            null,
            $trimmedName,
            $normalizedEmail,
            password_hash($password, PASSWORD_DEFAULT),
            User::ROLE_USER,
        );

        try {
            $this->userRepository->save($user);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new ValidationException(['Konto dla tego adresu e-mail już istnieje.']);
            }
            throw $exception;
        }

        return $user;
    }

    public function logout(): void
    {
        $this->cachedUser = null;
        $this->userLoaded = true;

        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function setFlash(string $key, string $message): void
    {
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }

        $_SESSION['_flash'][$key] = $message;
    }

    public function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash'])
            && is_array($_SESSION['_flash'])
            && isset($_SESSION['_flash'][$key])
            && is_string($_SESSION['_flash'][$key])
            && $_SESSION['_flash'][$key] !== '';
    }

    public function consumeFlash(string $key): ?string
    {
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }

        $message = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return is_string($message) && $message !== '' ? $message : null;
    }

    private function clearSessionUser(): void
    {
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_email'],
            $_SESSION['user_name'],
            $_SESSION['user_role'],
            $_SESSION['logged_in_at'],
        );
    }
}
