<?php
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];
$success = is_string($success ?? null) ? $success : null;
$warning = is_string($warning ?? null) && $warning !== '' ? $warning : null;
$notice = is_string($notice ?? null) ? $notice : null;
?>
<main id="main-content" tabindex="-1" class="auth-page">
    <div class="auth-shell">
        <header class="auth-topbar">
            <a href="/" class="logo">VocabHub</a>
            <div class="auth-topbar-actions">
                <?php include __DIR__ . '/components/locale-switcher.html.php'; ?>
                <button
                    type="button"
                    id="theme-toggle"
                    class="theme-toggle"
                    aria-label="<?= htmlspecialchars($t('nav.theme_enable_dark'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-pressed="false"
                    title="<?= htmlspecialchars($t('nav.theme_toggle_title'), ENT_QUOTES, 'UTF-8') ?>"
                ><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
            </div>
        </header>

        <section class="auth-card" aria-labelledby="login-heading">
            <div class="auth-header">
                <h1 id="login-heading" class="auth-title"><?= htmlspecialchars($t('auth.login_heading'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth-subtitle"><?= htmlspecialchars($t('auth.login_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <?php if ($success !== null): ?>
                <div class="auth-banner auth-banner-success" role="status">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($warning !== null): ?>
                <div class="auth-banner auth-banner-warning" role="status">
                    <?= htmlspecialchars($warning, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($notice !== null): ?>
                <div class="auth-banner auth-banner-notice" role="status">
                    <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="form-errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="login" method="post" action="/login" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="login-email" class="form-label"><i class="fa-solid fa-at" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="email"
                        id="login-email"
                        name="email"
                        class="form-input"
                        placeholder="<?= htmlspecialchars($t('auth.placeholder_email'), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                        aria-describedby="login-email-error"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <p id="login-email-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="login-password" class="form-label"><i class="fa-solid fa-key" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_password'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        class="form-input"
                        placeholder="••••••••"
                        maxlength="72"
                        required
                        autocomplete="current-password"
                        aria-describedby="login-password-error"
                    >
                    <p id="login-password-error" class="field-error" aria-live="polite"></p>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= htmlspecialchars($t('auth.login_submit'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>

            <footer class="auth-footer">
                <p><?= htmlspecialchars($t('auth.login_no_account'), ENT_QUOTES, 'UTF-8') ?> <a href="/register" class="auth-link"><?= htmlspecialchars($t('nav.register'), ENT_QUOTES, 'UTF-8') ?></a></p>
            </footer>
        </section>
    </div>
</main>
