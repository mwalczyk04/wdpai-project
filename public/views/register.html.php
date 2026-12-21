<?php
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];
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

        <section class="auth-card" aria-labelledby="register-heading">
            <div class="auth-header">
                <h1 id="register-heading" class="auth-title"><?= htmlspecialchars($t('auth.register_heading'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth-subtitle"><?= htmlspecialchars($t('auth.register_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="form-errors" role="alert">
                    <strong><?= htmlspecialchars($t('common.form_errors_heading'), ENT_QUOTES, 'UTF-8') ?></strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="register" method="post" action="/register" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="register-name" class="form-label"><i class="fa-solid fa-user" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="text"
                        id="register-name"
                        name="name"
                        class="form-input"
                        placeholder="<?= htmlspecialchars($t('auth.placeholder_name'), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        required
                        autocomplete="name"
                        aria-describedby="register-name-error"
                        value="<?= htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <p id="register-name-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="register-email" class="form-label"><i class="fa-solid fa-at" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="email"
                        id="register-email"
                        name="email"
                        class="form-input"
                        placeholder="<?= htmlspecialchars($t('auth.placeholder_email'), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                        aria-describedby="register-email-error"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <p id="register-email-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="register-password" class="form-label"><i class="fa-solid fa-key" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_password_hint'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="password"
                        id="register-password"
                        name="password"
                        class="form-input"
                        placeholder="••••••••"
                        minlength="8"
                        maxlength="72"
                        required
                        autocomplete="new-password"
                        aria-describedby="register-password-error"
                    >
                    <p id="register-password-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="register-confirm-password" class="form-label"><i class="fa-solid fa-key" aria-hidden="true"></i> <?= htmlspecialchars($t('auth.label_confirm_password'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        type="password"
                        id="register-confirm-password"
                        name="confirm_password"
                        class="form-input"
                        placeholder="••••••••"
                        minlength="8"
                        maxlength="72"
                        required
                        autocomplete="new-password"
                        aria-describedby="register-confirm-password-error"
                    >
                    <p id="register-confirm-password-error" class="field-error" aria-live="polite"></p>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= htmlspecialchars($t('auth.register_submit'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>

            <footer class="auth-footer">
                <p><?= htmlspecialchars($t('auth.register_have_account'), ENT_QUOTES, 'UTF-8') ?> <a href="/login" class="auth-link"><?= htmlspecialchars($t('nav.login'), ENT_QUOTES, 'UTF-8') ?></a></p>
            </footer>
        </section>
    </div>
</main>
