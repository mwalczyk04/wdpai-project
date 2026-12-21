<?php
$csrfToken = (string) ($csrfToken ?? '');
$currentUserId = (int) ($currentUserId ?? 0);
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <section
        class="users-panel"
        data-users-panel
        data-endpoint="/api/users"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-current-user-id="<?= $currentUserId ?>"
    >
        <header class="page-header page-header-row users-panel__header">
            <div>
                <p class="users-panel__eyebrow"><?= htmlspecialchars($t('admin.eyebrow'), ENT_QUOTES, 'UTF-8') ?></p>
                <h1 class="page-title"><?= htmlspecialchars($t('admin.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-users-refresh><?= htmlspecialchars($t('common.refresh'), ENT_QUOTES, 'UTF-8') ?></button>
        </header>

        <p class="users-panel__status" data-users-status role="status" aria-live="polite">
            <?= htmlspecialchars($t('admin.loading'), ENT_QUOTES, 'UTF-8') ?>
        </p>

        <ul class="users-list" data-users-list aria-label="<?= htmlspecialchars($t('admin.list_aria'), ENT_QUOTES, 'UTF-8') ?>"></ul>
    </section>
</main>
