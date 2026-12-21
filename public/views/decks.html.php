<?php

use App\Model\Deck;
use App\Model\User;

$decks = is_array($decks ?? null) ? $decks : [];
$cardCounts = is_array($cardCounts ?? null) ? $cardCounts : [];
$dueCounts = is_array($dueCounts ?? null) ? $dueCounts : [];
$errors = is_array($errors ?? null) ? $errors : [];
$isLoggedIn = ($currentUser ?? null) instanceof User;
?>
<main id="main-content" tabindex="-1" class="container main-content" data-decks-catalog data-endpoint="/api/decks">
    <header class="page-header page-header-row">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($t('decks.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars($t('decks.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="/decks/create" class="btn btn-primary"><?= htmlspecialchars($t('home.create_deck_btn'), ENT_QUOTES, 'UTF-8') ?></a>
    </header>

    <?php if ($errors !== []): ?>
        <div class="form-errors" role="alert">
            <strong><?= htmlspecialchars($t('common.problem_heading'), ENT_QUOTES, 'UTF-8') ?></strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="catalog-toolbar" aria-label="<?= htmlspecialchars($t('decks.toolbar_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="search-wrapper">
            <input
                type="search"
                id="deck-search"
                name="q"
                placeholder="<?= htmlspecialchars($t('decks.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                class="search-input"
                aria-label="<?= htmlspecialchars($t('decks.search_aria'), ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="filters-row">
            <div class="filters-left">
                <select id="deck-language-filter" name="language" class="filter-select" aria-label="<?= htmlspecialchars($t('decks.language_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value=""><?= htmlspecialchars($t('decks.all_languages'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (array_keys(Deck::ALLOWED_LANGUAGES) as $code): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($translator->getLanguageLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="level-group" role="group" aria-label="<?= htmlspecialchars($t('decks.level_group_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="button" class="level-btn active" data-level="" aria-pressed="true"><?= htmlspecialchars($t('decks.level_all'), ENT_QUOTES, 'UTF-8') ?></button>
                    <?php foreach (Deck::ALLOWED_CEFR_LEVELS as $level): ?>
                        <button
                            type="button"
                            class="level-btn"
                            data-level="<?= htmlspecialchars((string) $level, ENT_QUOTES, 'UTF-8') ?>"
                            aria-pressed="false"
                        ><?= htmlspecialchars((string) $level, ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="filters-right">
                <select id="deck-sort" name="sort" class="filter-select" aria-label="<?= htmlspecialchars($t('decks.sort_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value="newest" selected><?= htmlspecialchars($t('decks.sort_newest'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="alphabetical"><?= htmlspecialchars($t('decks.sort_alphabetical'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="cards_desc"><?= htmlspecialchars($t('decks.sort_cards_desc'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </div>
        </div>
    </section>

    <p id="decks-status" class="catalog-status" role="status" aria-live="polite"></p>

    <div id="decks-results">
        <?php if ($decks === []): ?>
            <section class="card empty-state" aria-label="<?= htmlspecialchars($t('decks.empty_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <h2 class="card-title"><?= htmlspecialchars($t('decks.empty_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="card-meta"><?= htmlspecialchars($t('decks.empty_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <div>
                    <a href="/decks/create" class="btn btn-primary"><?= htmlspecialchars($t('decks.empty_cta'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </section>
        <?php else: ?>
            <section class="deck-grid" aria-label="<?= htmlspecialchars($t('decks.list_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($decks as $deck): ?>
                    <?php
                    /** @var Deck $deck */
                    $deckId = (int) $deck->getId();
                    $status = $deck->getStatus();
                    $statusClass = match ($status) {
                        'published' => 'badge-status-published',
                        'draft' => 'badge-status-draft',
                        'archived' => 'badge-status-archived',
                        default => '',
                    };
                    $cardsCount = (int) ($cardCounts[$deckId] ?? 0);
                    ?>
                    <article class="card">
                        <?php $coverPath = $deck->getCoverPath(); ?>
                        <?php if ($coverPath !== null && str_starts_with($coverPath, '/uploads/covers/')): ?>
                            <div class="card-cover">
                                <img
                                    src="<?= htmlspecialchars($coverPath, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($t('common.cover_alt', ['title' => $deck->getTitle()]), ENT_QUOTES, 'UTF-8') ?>"
                                    class="card-cover-img"
                                    loading="lazy"
                                >
                            </div>
                        <?php endif; ?>
                        <header class="card-tags">
                            <span class="badge"><?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge"><?= htmlspecialchars($t('common.level', ['level' => $deck->getCefrLevel()]), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge badge-status <?= $statusClass ?>"><?= htmlspecialchars($translator->getStatusLabel($status), ENT_QUOTES, 'UTF-8') ?></span>
                        </header>
                        <h2 class="card-title"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="card-meta">
                            <?= htmlspecialchars($translator->formatCardCount($cardsCount), ENT_QUOTES, 'UTF-8') ?><?php if ($isLoggedIn && $cardsCount > 0): ?> ·
                                <?php $dueCount = (int) ($dueCounts[$deckId] ?? 0); ?>
                                <span class="due-indicator <?= $dueCount > 0 ? 'due-indicator--pending' : 'due-indicator--done' ?>">
                                    <?= htmlspecialchars($dueCount > 0 ? $t('common.due_count', ['count' => $dueCount]) : $t('common.caught_up'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?> ·
                            <?= htmlspecialchars($translator->getShortDescription($deck->getDescription()), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <a href="/decks/<?= $deckId ?>" class="btn btn-outline card-study-btn"><?= htmlspecialchars($t('common.study'), ENT_QUOTES, 'UTF-8') ?></a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>

    <nav class="pagination" aria-label="<?= htmlspecialchars($t('decks.summary_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <span id="decks-count-info" class="pagination-info"><?= htmlspecialchars($t('decks.total_count', ['count' => count($decks)]), ENT_QUOTES, 'UTF-8') ?></span>
    </nav>
</main>
