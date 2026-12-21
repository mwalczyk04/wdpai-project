<?php
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];
$languages = is_array($languages ?? null) ? $languages : [];
$cefrLevels = is_array($cefrLevels ?? null) ? $cefrLevels : [];
$statuses = is_array($statuses ?? null) ? $statuses : [];
$formHeading = (string) ($formHeading ?? $t('deck_form.create_heading'));
$formAction = (string) ($formAction ?? '/decks/create');
$cancelUrl = (string) ($cancelUrl ?? '/decks');
$submitLabel = (string) ($submitLabel ?? $t('deck_form.create_submit'));
$isEdit = !empty($deleteAction);
$existingCoverPath = is_string($old['cover_path'] ?? null) && $old['cover_path'] !== '' ? $old['cover_path'] : null;
$removeCoverChecked = !empty($old['remove_cover']);

$cardRows = is_array($old['cards'] ?? null) ? $old['cards'] : [];
$activeCardsCount = count(array_filter(
    $cardRows,
    static fn (mixed $row): bool => is_array($row)
        && empty($row['delete'])
        && (($row['id'] ?? null) !== null || trim((string) ($row['front'] ?? '')) !== '' || trim((string) ($row['back'] ?? '')) !== ''),
));

if ($errors === []) {
    $blankCount = $isEdit ? 1 : ($cardRows === [] ? 1 : 0);
    for ($i = 0; $i < $blankCount; $i++) {
        $cardRows[] = ['id' => null, 'front' => '', 'back' => '', 'example' => '', 'delete' => false];
    }
}
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <form id="deck-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

        <div class="deck-create-header">
            <h1 class="page-title"><?= htmlspecialchars($formHeading, ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="deck-create-actions">
                <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('common.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                <button type="submit" class="btn btn-primary"><?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?></button>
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

        <section class="form-box" aria-labelledby="general-info-heading">
            <h2 id="general-info-heading" class="form-box-title"><?= htmlspecialchars($t('deck_form.general_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="form-field">
                <label for="deck-title" class="field-label"><?= htmlspecialchars($t('deck_form.title_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    type="text"
                    id="deck-title"
                    name="title"
                    class="field-input"
                    maxlength="150"
                    required
                    placeholder="<?= htmlspecialchars($t('deck_form.title_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-describedby="deck-title-error"
                    value="<?= htmlspecialchars((string) ($old['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
                <p id="deck-title-error" class="field-error" aria-live="polite"></p>
            </div>

            <div class="form-field">
                <label for="deck-description" class="field-label"><?= htmlspecialchars($t('deck_form.desc_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea
                    id="deck-description"
                    name="description"
                    class="field-input"
                    rows="3"
                    placeholder="<?= htmlspecialchars($t('deck_form.desc_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= htmlspecialchars((string) ($old['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="grid-three-cols">
                <div class="form-field">
                    <label for="deck-lang" class="field-label"><?= htmlspecialchars($t('deck_form.lang_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="deck-lang" name="language" class="field-select">
                        <?php foreach (array_keys($languages) as $code): ?>
                            <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= ($old['language'] ?? 'en') === $code ? ' selected' : '' ?>>
                                <?= htmlspecialchars($translator->getLanguageLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="deck-level" class="field-label"><?= htmlspecialchars($t('deck_form.cefr_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="deck-level" name="cefr_level" class="field-select">
                        <?php foreach ($cefrLevels as $level): ?>
                            <option value="<?= htmlspecialchars((string) $level, ENT_QUOTES, 'UTF-8') ?>"<?= ($old['cefr_level'] ?? 'A1') === $level ? ' selected' : '' ?>>
                                <?= htmlspecialchars((string) $level, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="deck-status" class="field-label"><?= htmlspecialchars($t('deck_form.status_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="deck-status" name="status" class="field-select">
                        <?php foreach (array_keys($statuses) as $code): ?>
                            <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= ($old['status'] ?? 'published') === $code ? ' selected' : '' ?>>
                                <?= htmlspecialchars($translator->getStatusLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-field">
                <label for="deck-cover" class="field-label"><?= htmlspecialchars($t('deck_form.cover_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <div class="upload-dropzone" id="cover-dropzone">
                    <input
                        type="file"
                        id="deck-cover"
                        name="cover"
                        class="cover-file-input"
                        accept="image/jpeg,image/png,image/webp"
                        aria-describedby="deck-cover-error"
                    >
                    <div class="cover-preview<?= $existingCoverPath === null ? ' is-hidden' : '' ?>" id="cover-preview" data-existing-src="<?= htmlspecialchars($existingCoverPath ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <img
                            id="cover-preview-img"
                            src="<?= htmlspecialchars($existingCoverPath ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($t('deck_form.cover_preview_alt'), ENT_QUOTES, 'UTF-8') ?>"
                            class="cover-preview-img"
                        >
                        <p id="cover-file-name" class="cover-file-name"><?= $existingCoverPath !== null ? htmlspecialchars($t('deck_form.cover_current'), ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </div>
                    <span class="upload-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                    <p class="upload-text"><?= htmlspecialchars($t('deck_form.cover_drop_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="cover-actions">
                        <button type="button" id="choose-cover-btn" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('deck_form.cover_choose'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="button" id="clear-cover-btn" class="btn btn-outline btn-auto is-hidden"><?= htmlspecialchars($t('deck_form.cover_clear'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                    <?php if ($existingCoverPath !== null): ?>
                        <label class="cover-remove-toggle">
                            <input
                                type="checkbox"
                                id="remove-cover-checkbox"
                                name="remove_cover"
                                value="1"<?= $removeCoverChecked ? ' checked' : '' ?>
                            >
                            <?= htmlspecialchars($t('deck_form.cover_remove'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endif; ?>
                </div>
                <p id="deck-cover-error" class="field-error" aria-live="polite"></p>
            </div>
        </section>

        <section class="form-box" aria-labelledby="cards-section-heading">
            <div class="cards-section-header">
                <h2 id="cards-section-heading" class="form-box-title"><?= htmlspecialchars($t('deck_form.cards_heading'), ENT_QUOTES, 'UTF-8') ?> (<span id="cards-count"><?= $activeCardsCount ?></span>)</h2>
                <button type="button" id="add-card-btn" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('deck_form.add_card'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>

            <div id="cards-container" class="cards-list" data-next-index="<?= count($cardRows) ?>">
                <?php foreach ($cardRows as $index => $row): ?>
                    <?php
                    $rowId = $row['id'] ?? null;
                    $rowNumber = (int) $index + 1;
                    $isMarkedDelete = !empty($row['delete']);
                    ?>
                    <div
                        class="card-row<?= $isMarkedDelete ? ' card-row-marked-delete' : '' ?>"
                        data-card-row
                        <?= $rowId !== null ? 'data-existing-card="1"' : '' ?>
                    >
                        <?php if ($rowId !== null): ?>
                            <input type="hidden" name="cards[<?= (int) $index ?>][id]" value="<?= (int) $rowId ?>">
                        <?php endif; ?>

                        <div class="card-row-header">
                            <span class="card-row-title"><?= htmlspecialchars($t('deck_form.card_row_title', ['number' => $rowNumber]), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($rowId !== null): ?>
                                <label class="card-delete-toggle">
                                    <input
                                        type="checkbox"
                                        class="card-delete-checkbox"
                                        name="cards[<?= (int) $index ?>][delete]"
                                        value="1"<?= $isMarkedDelete ? ' checked' : '' ?>
                                    >
                                    <?= htmlspecialchars($t('deck_form.card_delete_toggle'), ENT_QUOTES, 'UTF-8') ?>
                                </label>
                            <?php else: ?>
                                <button type="button" class="btn-remove-card"><?= htmlspecialchars($t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                            <?php endif; ?>
                        </div>

                        <div class="grid-two-cols">
                            <div class="form-field">
                                <label for="card-front-<?= (int) $index ?>" class="field-label"><?= htmlspecialchars($t('deck_form.card_front_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    type="text"
                                    id="card-front-<?= (int) $index ?>"
                                    name="cards[<?= (int) $index ?>][front]"
                                    class="field-input"
                                    maxlength="200"
                                    placeholder="<?= htmlspecialchars($t('deck_form.card_front_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                    data-card-field="front"
                                    aria-describedby="card-front-<?= (int) $index ?>-error"
                                    value="<?= htmlspecialchars((string) ($row['front'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <p id="card-front-<?= (int) $index ?>-error" class="field-error" aria-live="polite"></p>
                            </div>
                            <div class="form-field">
                                <label for="card-back-<?= (int) $index ?>" class="field-label"><?= htmlspecialchars($t('deck_form.card_back_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    type="text"
                                    id="card-back-<?= (int) $index ?>"
                                    name="cards[<?= (int) $index ?>][back]"
                                    class="field-input"
                                    maxlength="200"
                                    placeholder="<?= htmlspecialchars($t('deck_form.card_back_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                    data-card-field="back"
                                    aria-describedby="card-back-<?= (int) $index ?>-error"
                                    value="<?= htmlspecialchars((string) ($row['back'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <p id="card-back-<?= (int) $index ?>-error" class="field-error" aria-live="polite"></p>
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="card-example-<?= (int) $index ?>" class="field-label"><?= htmlspecialchars($t('deck_form.card_example_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input
                                type="text"
                                id="card-example-<?= (int) $index ?>"
                                name="cards[<?= (int) $index ?>][example]"
                                class="field-input"
                                maxlength="1000"
                                placeholder="<?= htmlspecialchars($t('deck_form.card_example_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                data-card-field="example"
                                aria-describedby="card-example-<?= (int) $index ?>-error"
                                value="<?= htmlspecialchars((string) ($row['example'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <p id="card-example-<?= (int) $index ?>-error" class="field-error" aria-live="polite"></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </form>

    <?php if (!empty($deleteAction) && !empty($deleteCsrfToken)): ?>
        <div class="deck-delete-actions">
            <form
                method="post"
                action="<?= htmlspecialchars((string) $deleteAction, ENT_QUOTES, 'UTF-8') ?>"
                class="inline-action-form"
                data-confirm="<?= htmlspecialchars($t('deck_form.delete_confirm'), ENT_QUOTES, 'UTF-8') ?>"
            >
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $deleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-outline btn-sm btn-danger-outline"><?= htmlspecialchars($t('deck_form.delete_deck'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </div>
    <?php endif; ?>
</main>
