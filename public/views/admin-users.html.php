<?php
$csrfToken = (string) ($csrfToken ?? '');
$currentUserId = (int) ($currentUserId ?? 0);
?>
<main class="container main-content">
    <section
        class="users-panel"
        data-users-panel
        data-endpoint="/api/users"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-current-user-id="<?= $currentUserId ?>"
    >
        <header class="page-header page-header-row users-panel__header">
            <div>
                <p class="users-panel__eyebrow">Administracja</p>
                <h1 class="page-title">Użytkownicy</h1>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-users-refresh>Odśwież</button>
        </header>

        <p class="users-panel__status" data-users-status role="status" aria-live="polite">
            Pobieranie użytkowników…
        </p>

        <ul class="users-list" data-users-list aria-label="Lista użytkowników"></ul>
    </section>
</main>
