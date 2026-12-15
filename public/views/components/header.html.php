<?php

use App\Model\User;

$currentUri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$isLoggedIn = $user !== null;
$logoutCsrfToken = (string) ($logoutCsrfToken ?? '');
?>
<header class="site-header">
    <div class="container header-content">
        <a href="/" class="logo">VocabHub</a>
        <nav aria-label="Główna nawigacja">
            <ul class="nav-links">
                <li><a href="/"<?= $currentUri === '/' ? ' aria-current="page"' : '' ?>>Pulpit</a></li>
                <li><a href="/decks"<?= str_starts_with($currentUri, '/decks') ? ' aria-current="page"' : '' ?>>Talie</a></li>
                <li><a href="/forum"<?= str_starts_with($currentUri, '/forum') ? ' aria-current="page"' : '' ?>>Forum</a></li>
                <?php if ($user !== null && $user->isAdmin()): ?>
                    <li><a href="/admin/users"<?= str_starts_with($currentUri, '/admin/users') ? ' aria-current="page"' : '' ?>>Użytkownicy</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="header-utils">
            <span>PL | EN</span>
            <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Włącz ciemny motyw" aria-pressed="false" title="Zmień motyw"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>

            <?php if ($isLoggedIn): ?>
                <div class="user-menu-wrapper">
                    <button type="button" id="avatar-toggle" class="avatar-badge avatar-btn" aria-expanded="false" aria-haspopup="true" aria-label="Menu konta" title="Konto użytkownika">
                        <?= htmlspecialchars($user->getInitials(), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <div id="user-dropdown" class="user-dropdown" hidden>
                        <div class="user-profile-header">
                            <span class="user-profile-avatar"><?= htmlspecialchars($user->getInitials(), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="user-profile-info">
                                <div class="user-profile-name-row">
                                    <strong><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($user->isAdmin()): ?>
                                        <span class="role-badge-admin">ADMIN</span>
                                    <?php endif; ?>
                                </div>
                                <small><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                        </div>
                        <hr class="user-dropdown-divider">
                        <form method="post" action="/logout" class="logout-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($logoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-logout">Wyloguj się</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="header-auth-actions">
                    <a href="/login" class="btn btn-outline btn-sm">Zaloguj się</a>
                    <a href="/register" class="btn btn-primary btn-sm">Zarejestruj się</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
