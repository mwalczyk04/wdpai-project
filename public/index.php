<?php

declare(strict_types=1);

use App\Controller\DeckController;
use App\Controller\DefaultController;
use App\Controller\ForumController;
use App\Controller\SecurityController;
use App\Database;
use App\Repository\CardRepository;
use App\Repository\DeckRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\AuthService;
use App\Service\CsrfService;
use App\Service\DeckService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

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

$database = new Database();
$csrfService = new CsrfService();
$pdo = null;
$authService = null;

$getConnection = static function () use ($database, &$pdo): PDO {
    if ($pdo === null) {
        $pdo = $database->connect();
    }

    return $pdo;
};

$getAuthService = static function () use ($getConnection, &$authService): AuthService {
    if ($authService === null) {
        $authService = new AuthService(new UserRepository($getConnection()));
    }

    return $authService;
};

$createDeckService = static function () use ($getConnection): DeckService {
    $connection = $getConnection();

    return new DeckService(
        $connection,
        new DeckRepository($connection),
        new CardRepository($connection),
    );
};

$routing = new Routing();
$routing->registerControllerFactory(
    DefaultController::class,
    static fn (): DefaultController => new DefaultController(
        $createDeckService(),
        $getAuthService(),
        $csrfService,
    ),
);
$routing->registerControllerFactory(
    DeckController::class,
    static fn (): DeckController => new DeckController(
        $createDeckService(),
        $getAuthService(),
        $csrfService,
    ),
);
$routing->registerControllerFactory(
    ForumController::class,
    static fn (): ForumController => new ForumController(
        $getAuthService(),
        $csrfService,
    ),
);
$routing->registerControllerFactory(
    SecurityController::class,
    static fn (): SecurityController => new SecurityController(
        $getAuthService(),
        $csrfService,
    ),
);

// TU BĘDZIEMY DEFINIOWAĆ WSZYSTKIE TRASY WYSTĘPUJĄCE W NASZYM PROJEKCIE
$routing->get('/', DefaultController::class, 'index');
$routing->get('/decks', DeckController::class, 'index');
$routing->get('/decks/create', DeckController::class, 'create');
$routing->post('/decks/create', DeckController::class, 'create');
$routing->get('/decks/{id}', DeckController::class, 'show');
$routing->get('/decks/{id}/edit', DeckController::class, 'edit');
$routing->post('/decks/{id}/edit', DeckController::class, 'edit');
$routing->post('/decks/{id}/delete', DeckController::class, 'delete');
$routing->get('/forum', ForumController::class, 'index');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->post('/logout', SecurityController::class, 'logout');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    (new DefaultController(
        $createDeckService(),
        $getAuthService(),
        $csrfService,
    ))->notFound();
}
