<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\TooManyRequestsException;
use App\Exception\ValidationException;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\MailService;
use App\Service\TranslationService;
use PDOException;
use RuntimeException;

/**
 * Handles login, registration, and logout workflows.
 */
final class SecurityController extends AppController
{
    private const string LOGIN_CSRF_KEY = 'auth_login';
    private const string REGISTER_CSRF_KEY = 'auth_register';
    private const string LOGOUT_CSRF_KEY = 'auth_logout';

    public function __construct(
        AuthService $authService,
        CsrfService $csrfService,
        private MailService $mailer,
        ?TranslationService $translator = null,
    ) {
        parent::__construct($authService, $csrfService, $translator);
    }

    public function login(): void
    {
        if ($this->getCurrentUser() !== null) {
            $this->redirect('/');
        }

        $loginTitle = $this->t('auth.login_page_title');

        if (!$this->isPost()) {
            $success = $this->authService?->consumeFlash('auth_success');
            if ($success === null && ($_GET['registered'] ?? '') === '1') {
                $success = $this->t('auth.registered_success');
            }

            $warning = (($_GET['mail'] ?? '') === 'failed')
                ? $this->t('auth.welcome_mail_failed')
                : null;

            $this->renderAuth('login', $loginTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::LOGIN_CSRF_KEY) ?? '',
                'success' => $success,
                'warning' => $warning,
                'notice' => $this->authService?->consumeFlash('auth_notice'),
                'old' => ['email' => ''],
                'errors' => [],
            ]);
            return;
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $submittedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

        if (!($this->csrfService?->validateToken($submittedToken, self::LOGIN_CSRF_KEY) ?? false)) {
            http_response_code(403);
            $this->renderAuth('login', $loginTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::LOGIN_CSRF_KEY) ?? '',
                'old' => ['email' => $email],
                'errors' => [$this->t('auth.form_expired')],
            ]);
            return;
        }

        $clientIp = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

        try {
            $user = $this->authService?->login($email, $password, $clientIp);
        } catch (TooManyRequestsException $exception) {
            http_response_code(429);
            header('Retry-After: ' . $exception->getRetryAfterSeconds());
            $this->renderAuth('login', $loginTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::LOGIN_CSRF_KEY) ?? '',
                'old' => ['email' => $email],
                'errors' => [$exception->getMessage()],
            ]);
            return;
        } catch (ValidationException $exception) {
            http_response_code(403);
            $this->renderAuth('login', $loginTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::LOGIN_CSRF_KEY) ?? '',
                'old' => ['email' => $email],
                'errors' => $exception->getErrors(),
            ]);
            return;
        }

        if ($user === null) {
            http_response_code(422);
            $this->renderAuth('login', $loginTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::LOGIN_CSRF_KEY) ?? '',
                'old' => ['email' => $email],
                'errors' => [$this->t('auth.invalid_credentials')],
            ]);
            return;
        }

        $this->redirect('/');
    }

    public function register(): void
    {
        if ($this->getCurrentUser() !== null) {
            $this->redirect('/');
        }

        $registerTitle = $this->t('auth.register_page_title');

        if (!$this->isPost()) {
            $this->renderAuth('register', $registerTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::REGISTER_CSRF_KEY) ?? '',
                'old' => ['name' => '', 'email' => ''],
                'errors' => [],
            ]);
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $submittedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        $old = ['name' => $name, 'email' => $email];

        if (!($this->csrfService?->validateToken($submittedToken, self::REGISTER_CSRF_KEY) ?? false)) {
            http_response_code(403);
            $this->renderAuth('register', $registerTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::REGISTER_CSRF_KEY) ?? '',
                'old' => $old,
                'errors' => [$this->t('auth.form_expired')],
            ]);
            return;
        }

        try {
            $this->authService?->register($name, $email, $password, $confirmPassword);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderAuth('register', $registerTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::REGISTER_CSRF_KEY) ?? '',
                'old' => $old,
                'errors' => $exception->getErrors(),
            ]);
            return;
        } catch (PDOException $exception) {
            error_log('User register error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderAuth('register', $registerTitle, [
                'csrfToken' => $this->csrfService?->getToken(self::REGISTER_CSRF_KEY) ?? '',
                'old' => $old,
                'errors' => [$this->t('auth.register_failed')],
            ]);
            return;
        }

        try {
            $this->mailer->sendWelcomeEmail($email, $name);
            $mailStatus = 'sent';
        } catch (RuntimeException $exception) {
            error_log('Welcome email error: ' . $exception->getMessage());
            $mailStatus = 'failed';
        }

        $this->redirect('/login?registered=1&mail=' . $mailStatus);
    }

    public function logout(): void
    {
        $submittedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

        if (!($this->csrfService?->validateToken($submittedToken, self::LOGOUT_CSRF_KEY) ?? false)) {
            $this->renderForbidden($this->t('error.csrf_invalid'));
            return;
        }

        $this->authService?->logout();
        $this->redirect('/login');
    }

    /** @param array<string, mixed> $variables */
    private function renderAuth(string $template, string $pageTitle, array $variables = []): void
    {
        $this->render($template, array_merge($variables, [
            'pageTitle' => $pageTitle,
            'styles' => ['/css/auth.css'],
            'scripts' => ['/js/auth-validation.js'],
            'hideHeader' => true,
        ]));
    }
}
