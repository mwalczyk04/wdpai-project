<style>
    .error-page {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: var(--space-2);
    }

    .error-code {
        font-size: clamp(4rem, 10vw, 6.5rem);
        font-weight: 800;
        color: var(--color-brand);
        line-height: 1;
    }

    .error-heading {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-text);
    }

    .error-desc {
        font-size: 1rem;
        color: var(--color-muted);
        max-width: 28rem;
        margin-bottom: var(--space-2);
    }

    .error-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: var(--space-2);
    }
</style>

<main class="container error-page">
    <span class="error-code"><?= (int) ($errorCode ?? 404) ?></span>
    <h1 class="error-heading"><?= htmlspecialchars((string) ($errorHeading ?? 'Nie znaleziono strony'), ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="error-desc"><?= htmlspecialchars((string) ($errorMessage ?? 'Strona lub zasób o podanym adresie nie istnieje.'), ENT_QUOTES, 'UTF-8') ?></p>
    <div class="error-actions">
        <a href="/" class="btn btn-primary">Wróć do strony głównej</a>
        <?php if ((int) ($errorCode ?? 404) === 401): ?>
            <a href="/login" class="btn btn-outline" style="width: auto;">Zaloguj się</a>
        <?php endif; ?>
    </div>
</main>
