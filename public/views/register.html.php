<?php
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];
?>
<main class="auth-page">
    <div class="auth-shell">
        <header class="auth-topbar">
            <a href="/" class="logo">VocabHub</a>
            <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Włącz ciemny motyw" aria-pressed="false" title="Zmień motyw"><i class="fa-regular fa-moon" aria-hidden="true"></i></button>
        </header>

        <section class="auth-card" aria-labelledby="register-heading">
            <div class="auth-header">
                <h1 id="register-heading" class="auth-title">Rejestracja</h1>
                <p class="auth-subtitle">Załóż konto i twórz własne talie fiszek</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="form-errors" role="alert">
                    <strong>Popraw błędy formularza:</strong>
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
                    <label for="register-name" class="form-label"><i class="fa-solid fa-user" aria-hidden="true"></i> Imię lub nick:</label>
                    <input
                        type="text"
                        id="register-name"
                        name="name"
                        class="form-input"
                        placeholder="Jan Kowalski"
                        maxlength="100"
                        required
                        autocomplete="name"
                        aria-describedby="register-name-error"
                        value="<?= htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <p id="register-name-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="register-email" class="form-label"><i class="fa-solid fa-at" aria-hidden="true"></i> Email:</label>
                    <input
                        type="email"
                        id="register-email"
                        name="email"
                        class="form-input"
                        placeholder="twoj@email.pl"
                        maxlength="255"
                        required
                        autocomplete="email"
                        aria-describedby="register-email-error"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <p id="register-email-error" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="register-password" class="form-label"><i class="fa-solid fa-key" aria-hidden="true"></i> Hasło (min. 8 znaków, litera i cyfra):</label>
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
                    <label for="register-confirm-password" class="form-label"><i class="fa-solid fa-key" aria-hidden="true"></i> Potwierdź hasło:</label>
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

                <button type="submit" class="btn btn-primary btn-block">Zarejestruj się</button>
            </form>

            <footer class="auth-footer">
                <p>Masz już konto? <a href="/login" class="auth-link">Zaloguj się</a></p>
            </footer>
        </section>
    </div>
</main>
