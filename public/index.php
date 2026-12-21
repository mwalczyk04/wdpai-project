<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\DeckApiController;
use App\Controller\DeckController;
use App\Controller\DefaultController;
use App\Controller\ForumApiController;
use App\Controller\ForumController;
use App\Controller\SecurityController;
use App\Controller\StudyApiController;
use App\Controller\UserApiController;
use App\Database;
use App\Repository\CardProgressRepository;
use App\Repository\CardRepository;
use App\Repository\DeckRepository;
use App\Repository\ForumReplyRepository;
use App\Repository\ForumThreadRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\AuthService;
use App\Service\CoverUploadService;
use App\Service\CsrfService;
use App\Service\DeckService;
use App\Service\ForumService;
use App\Service\MailService;
use App\Service\SrsService;
use App\Service\TranslationService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');

set_exception_handler(static function (Throwable $exception): never {
    error_log(sprintf(
        'Unhandled %s: %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
    ));

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    $translator = null;
    try {
        $translator = new TranslationService();
    } catch (Throwable) {
    }

    $locale = $translator?->getLocale() ?? 'pl';
    $t = static fn (string $key, array $params = []): string => $translator?->t($key, $params) ?? $key;
    $errorHeading = $translator !== null ? $translator->t('error.500_heading') : 'Błąd serwera';
    $errorMessage = $translator !== null
        ? $translator->t('error.500_message')
        : 'Wystąpił nieoczekiwany błąd serwera. Spróbuj ponownie później.';

    if (str_starts_with($requestPath, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['error' => $errorMessage],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
        exit;
    }

    try {
        $pageTitle = '500 — ' . $errorHeading;
        $errorCode = 500;
        $hideHeader = true;
        $jsTranslations = $translator?->getJsTranslations() ?? [];

        $viewsPath = __DIR__ . '/views';
        ob_start();
        require $viewsPath . '/error.html.php';
        $content = (string) ob_get_clean();
        require $viewsPath . '/layout.html.php';
    } catch (Throwable) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $errorMessage;
    }

    exit;
});

$forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || $forwardedProto === 'https';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$translationService = new TranslationService($isHttps);
$database = new Database();
$csrfService = new CsrfService();
$coverUploadService = new CoverUploadService();
$pdo = null;
$userRepository = null;
$authService = null;

$getConnection = static function () use ($database, &$pdo): PDO {
    if ($pdo === null) {
        $pdo = $database->connect();
    }

    return $pdo;
};

$getUserRepository = static function () use ($getConnection, &$userRepository): UserRepository {
    if ($userRepository === null) {
        $userRepository = new UserRepository($getConnection());
    }

    return $userRepository;
};

$getAuthService = static function () use ($getConnection, $getUserRepository, &$authService): AuthService {
    if ($authService === null) {
        $authService = new AuthService(
            $getUserRepository(),
            new LoginAttemptRepository($getConnection()),
        );
    }

    return $authService;
};

$createDeckService = static function () use ($getConnection, $coverUploadService): DeckService {
    $connection = $getConnection();

    return new DeckService(
        $connection,
        new DeckRepository($connection),
        new CardRepository($connection),
        $coverUploadService,
    );
};

$createForumService = static function () use ($getConnection): ForumService {
    $connection = $getConnection();

    return new ForumService(
        $connection,
        new ForumThreadRepository($connection),
        new ForumReplyRepository($connection),
    );
};

$createSrsService = static function () use ($getConnection): SrsService {
    $connection = $getConnection();

    return new SrsService(
        new CardProgressRepository($connection),
        new CardRepository($connection),
        new DeckRepository($connection),
    );
};

$routing = new Routing();
$routing->registerControllerFactory(
    DefaultController::class,
    static fn (): DefaultController => new DefaultController(
        $createDeckService(),
        $createForumService(),
        $createSrsService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    DeckController::class,
    static fn (): DeckController => new DeckController(
        $createDeckService(),
        $createSrsService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    DeckApiController::class,
    static fn (): DeckApiController => new DeckApiController(
        $createDeckService(),
        $createSrsService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    ForumController::class,
    static fn (): ForumController => new ForumController(
        $createForumService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    ForumApiController::class,
    static fn (): ForumApiController => new ForumApiController(
        $createForumService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    SecurityController::class,
    static fn (): SecurityController => new SecurityController(
        $getAuthService(),
        $csrfService,
        new MailService(),
        $translationService,
    ),
);
$routing->registerControllerFactory(
    AdminController::class,
    static fn (): AdminController => new AdminController(
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    UserApiController::class,
    static fn (): UserApiController => new UserApiController(
        $getUserRepository(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);
$routing->registerControllerFactory(
    StudyApiController::class,
    static fn (): StudyApiController => new StudyApiController(
        $createSrsService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ),
);

// TU BĘDZIEMY DEFINIOWAĆ WSZYSTKIE TRASY WYSTĘPUJĄCE W NASZYM PROJEKCIE
$routing->get('/', DefaultController::class, 'index');
$routing->post('/locale', DefaultController::class, 'switchLocale');
$routing->get('/decks', DeckController::class, 'index');
$routing->get('/decks/create', DeckController::class, 'create');
$routing->post('/decks/create', DeckController::class, 'create');
$routing->get('/decks/{id}', DeckController::class, 'show');
$routing->get('/decks/{id}/edit', DeckController::class, 'edit');
$routing->post('/decks/{id}/edit', DeckController::class, 'edit');
$routing->post('/decks/{id}/delete', DeckController::class, 'delete');
$routing->get('/forum', ForumController::class, 'index');
$routing->get('/forum/create', ForumController::class, 'create');
$routing->post('/forum/create', ForumController::class, 'create');
$routing->get('/forum/{id}', ForumController::class, 'show');
$routing->get('/forum/{id}/edit', ForumController::class, 'edit');
$routing->post('/forum/{id}/edit', ForumController::class, 'edit');
$routing->post('/forum/{id}/delete', ForumController::class, 'delete');
$routing->post('/forum/{id}/pin', ForumController::class, 'togglePin');
$routing->post('/forum/{id}/lock', ForumController::class, 'toggleLock');
$routing->post('/forum/{id}/replies', ForumController::class, 'storeReply');
$routing->post('/forum/replies/{id}/edit', ForumController::class, 'updateReply');
$routing->post('/forum/replies/{id}/delete', ForumController::class, 'deleteReply');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->get('/admin/users', AdminController::class, 'users');
$routing->get('/api/decks', DeckApiController::class, 'index');
$routing->post('/api/cards/{id}/review', StudyApiController::class, 'review');
$routing->post('/api/forum/threads/{id}/vote', ForumApiController::class, 'voteThread');
$routing->post('/api/forum/replies/{id}/vote', ForumApiController::class, 'voteReply');
$routing->get('/api/users', UserApiController::class, 'index');
$routing->patch('/api/users/{id}/block', UserApiController::class, 'block');
$routing->delete('/api/users/{id}', UserApiController::class, 'delete');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_starts_with($requestPath, '/api/')) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['error' => $translationService->t('api.not_found')],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
        exit;
    }

    (new DefaultController(
        $createDeckService(),
        $createForumService(),
        $createSrsService(),
        $getAuthService(),
        $csrfService,
        $translationService,
    ))->notFound();
}
