<?php

use App\Model\ForumThread;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$languages = is_array($languages ?? null) ? $languages : ForumThread::ALLOWED_LANGUAGES;
$categories = is_array($categories ?? null) ? $categories : ForumThread::ALLOWED_CATEGORIES;
$deleteAction = is_string($deleteAction ?? null) && $deleteAction !== '' ? $deleteAction : null;
$deleteCsrfToken = (string) ($deleteCsrfToken ?? '');
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <form id="forum-thread-form" method="post" action="<?= htmlspecialchars((string) ($formAction ?? '/forum/create'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

        <div class="forum-form-header">
            <h1 class="page-title"><?= htmlspecialchars((string) ($formHeading ?? $t('forum.form_create_heading')), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="forum-form-actions">
                <a href="<?= htmlspecialchars((string) ($cancelUrl ?? '/forum'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('common.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                <button type="submit" class="btn btn-primary"><?= htmlspecialchars((string) ($submitLabel ?? $t('forum.form_create_submit')), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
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

        <section class="forum-form-card" aria-labelledby="thread-details-heading">
            <h2 id="thread-details-heading" class="replies-heading"><?= htmlspecialchars($t('forum.form_section_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="forum-field">
                <label for="thread-title" class="forum-label"><?= htmlspecialchars($t('forum.form_title_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    type="text"
                    id="thread-title"
                    name="title"
                    class="forum-input"
                    minlength="5"
                    maxlength="180"
                    required
                    placeholder="<?= htmlspecialchars($t('forum.form_title_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars((string) ($old['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="forum-form-grid">
                <div class="forum-field">
                    <label for="thread-language" class="forum-label"><?= htmlspecialchars($t('forum.form_lang_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="thread-language" name="language" class="forum-select">
                        <?php foreach (array_keys($languages) as $code): ?>
                            <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= ($old['language'] ?? 'general') === $code ? ' selected' : '' ?>>
                                <?= htmlspecialchars($translator->getLanguageLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="forum-field">
                    <label for="thread-category" class="forum-label"><?= htmlspecialchars($t('forum.form_cat_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="thread-category" name="category" class="forum-select">
                        <?php foreach (array_keys($categories) as $code): ?>
                            <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= ($old['category'] ?? 'general') === $code ? ' selected' : '' ?>>
                                <?= htmlspecialchars($translator->getCategoryLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="forum-field">
                <label for="thread-body" class="forum-label"><?= htmlspecialchars($t('forum.form_body_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea
                    id="thread-body"
                    name="body"
                    class="reply-textarea"
                    rows="8"
                    minlength="10"
                    maxlength="5000"
                    required
                    placeholder="<?= htmlspecialchars($t('forum.form_body_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= htmlspecialchars((string) ($old['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </section>
    </form>

    <?php if ($deleteAction !== null): ?>
        <div class="forum-delete-bar">
            <form
                method="post"
                action="<?= htmlspecialchars($deleteAction, ENT_QUOTES, 'UTF-8') ?>"
                data-confirm="<?= htmlspecialchars($t('forum.delete_thread_confirm'), ENT_QUOTES, 'UTF-8') ?>"
            >
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($deleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-danger-outline"><?= htmlspecialchars($t('forum.form_delete_thread'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </div>
    <?php endif; ?>
</main>
