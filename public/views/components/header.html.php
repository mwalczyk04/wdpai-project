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
        <nav aria-label="<?= htmlspecialchars($t('nav.aria_label'), ENT_QUOTES, 'UTF-8') ?>">
            <ul class="nav-links">
                <li><a href="/"<?= $currentUri === '/' ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($t('nav.home'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/decks"<?= str_starts_with($currentUri, '/decks') ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($t('nav.decks'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/forum"<?= str_starts_with($currentUri, '/forum') ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($t('nav.forum'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php if ($user !== null && $user->isAdmin()): ?>
                    <li><a href="/admin/users"<?= str_starts_with($currentUri, '/admin/users') ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($t('nav.users'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="header-utils">
            <?php include __DIR__ . '/locale-switcher.html.php'; ?>
            <button
                type="button"
                id="theme-toggle"
                class="theme-toggle"
                aria-label="<?= htmlspecialchars($t('nav.theme_enable_dark'), ENT_QUOTES, 'UTF-8') ?>"
                aria-pressed="false"
                title="<?= htmlspecialchars($t('nav.theme_toggle_title'), ENT_QUOTES, 'UTF-8') ?>"
            ><i class="fa-regular fa-moon" aria-hidden="true"></i></button>

            <?php if ($isLoggedIn): ?>
                <div class="user-menu-wrapper">
                    <button
                        type="button"
                        id="avatar-toggle"
                        class="avatar-badge avatar-btn"
                        aria-expanded="false"
                        aria-haspopup="true"
                        aria-label="<?= htmlspecialchars($t('nav.account_menu'), ENT_QUOTES, 'UTF-8') ?>"
                        title="<?= htmlspecialchars($t('nav.account_title'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <?= htmlspecialchars($user->getInitials(), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <div id="user-dropdown" class="user-dropdown" hidden>
                        <div class="user-profile-header">
                            <span class="user-profile-avatar"><?= htmlspecialchars($user->getInitials(), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="user-profile-info">
                                <div class="user-profile-name-row">
                                    <strong><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($user->isAdmin()): ?>
                                        <span class="role-badge-admin"><?= htmlspecialchars($t('common.role_admin'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <small><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                        </div>
                        <hr class="user-dropdown-divider">
                        <form method="post" action="/logout" class="logout-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($logoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-logout"><?= htmlspecialchars($t('nav.logout'), ENT_QUOTES, 'UTF-8') ?></button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="header-auth-actions">
                    <a href="/login" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('nav.login'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/register" class="btn btn-primary btn-sm"><?= htmlspecialchars($t('nav.register'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
