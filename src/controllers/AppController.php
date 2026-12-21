<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\TranslationService;

abstract class AppController
{
    public function __construct(
        protected ?AuthService $authService = null,
        protected ?CsrfService $csrfService = null,
        protected ?TranslationService $translator = null,
    ) {
    }

    protected function translator(): TranslationService
    {
        return $this->translator ??= new TranslationService();
    }

    /**
     * @param array<string, int|float|string> $params
     */
    protected function t(string $key, array $params = []): string
    {
        return $this->translator()->t($key, $params);
    }

    protected function isGet(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    protected function getCurrentUser(): ?User
    {
        return $this->authService?->getCurrentUser();
    }

    protected function requireAuthenticatedUser(?string $flashMessage = null): ?User
    {
        $user = $this->getCurrentUser();
        if ($user !== null) {
            return $user;
        }

        if ($this->isPost()) {
            $this->renderErrorPage(
                401,
                $this->t('error.401_heading'),
                $this->t('error.401_message'),
            );
            return null;
        }

        if (!($this->authService?->hasFlash('auth_notice') ?? false)) {
            $this->authService?->setFlash(
                'auth_notice',
                $flashMessage ?? $this->t('auth.notice_default'),
            );
        }
        $this->redirect('/login');
    }

    protected function render(string $template, array $variables = []): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/public/views';
        $templatePath = $viewsPath . '/' . $template . '.html.php';
        $layoutPath = $viewsPath . '/layout.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $translator = $this->translator();
        $variables['translator'] = $translator;
        $variables['locale'] = $translator->getLocale();
        $variables['t'] = static fn (string $key, array $params = []): string => $translator->t($key, $params);
        $variables['localeCsrfToken'] = $this->csrfService?->getToken(DefaultController::LOCALE_CSRF_KEY) ?? '';
        $variables['jsTranslations'] = $translator->getJsTranslations();

        if (!array_key_exists('currentUser', $variables)) {
            $currentUser = $this->getCurrentUser();
            $variables['currentUser'] = $currentUser;
            $variables['logoutCsrfToken'] = $currentUser !== null
                ? ($this->csrfService?->getToken('auth_logout') ?? '')
                : '';
        }

        extract($variables, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }

    protected function renderNotFound(): void
    {
        $this->renderErrorPage(
            404,
            $this->t('error.404_heading'),
            $this->t('error.404_message'),
        );
    }

    protected function renderForbidden(?string $message = null): void
    {
        $this->renderErrorPage(
            403,
            $this->t('error.403_heading'),
            $message ?? $this->t('error.403_message'),
        );
    }

    protected function renderErrorPage(int $statusCode, string $heading, string $message): void
    {
        http_response_code($statusCode);
        $this->render('error', [
            'pageTitle' => $this->t('error.page_title', ['code' => $statusCode, 'heading' => $heading]),
            'errorCode' => $statusCode,
            'errorHeading' => $heading,
            'errorMessage' => $message,
            'hideHeader' => true,
        ]);
    }

    /**
     * Sends a JSON response and terminates request execution.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
        exit;
    }

    /**
     * Sends an empty 204 No Content response and terminates request execution.
     */
    protected function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    /**
     * Sends an HTTP redirect response and terminates request execution.
     */
    protected function redirect(string $path, int $statusCode = 303): never
    {
        $safePath = str_replace(["\r", "\n"], '', $path);
        header('Location: ' . $safePath, true, $statusCode);
        exit;
    }
}
