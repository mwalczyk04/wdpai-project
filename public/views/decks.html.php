<?php

use App\Model\Card;
use App\Model\Deck;
use App\Model\User;

$decks = is_array($decks ?? null) ? $decks : [];
$cardCounts = is_array($cardCounts ?? null) ? $cardCounts : [];
$dueCounts = is_array($dueCounts ?? null) ? $dueCounts : [];
$errors = is_array($errors ?? null) ? $errors : [];
$isLoggedIn = ($currentUser ?? null) instanceof User;
?>
<main class="container main-content" data-decks-catalog data-endpoint="/api/decks">
    <header class="page-header page-header-row">
        <div>
            <h1 class="page-title">Przeglądaj talie</h1>
            <p class="page-subtitle">Publiczne i własne talie fiszek</p>
        </div>
        <a href="/decks/create" class="btn btn-primary">+ Utwórz talię</a>
    </header>

    <?php if ($errors !== []): ?>
        <div class="form-errors" role="alert">
            <strong>Wystąpił problem:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="catalog-toolbar" aria-label="Wyszukiwarka i filtry">
        <div class="search-wrapper">
            <input
                type="search"
                id="deck-search"
                name="q"
                placeholder="Szukaj talii po słowie kluczowym..."
                class="search-input"
                aria-label="Szukaj talii po słowie kluczowym"
            >
        </div>

        <div class="filters-row">
            <div class="filters-left">
                <select id="deck-language-filter" name="language" class="filter-select" aria-label="Wybierz język">
                    <option value="">Wszystkie języki</option>
                    <?php foreach (Deck::ALLOWED_LANGUAGES as $code => $label): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="level-group" role="group" aria-label="Filtruj po poziomie trudności">
                    <button type="button" class="level-btn active" data-level="" aria-pressed="true">Wszystkie</button>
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
                <select id="deck-sort" name="sort" class="filter-select" aria-label="Sortowanie">
                    <option value="newest" selected>Najnowsze</option>
                    <option value="alphabetical">Alfabetycznie (A–Z)</option>
                    <option value="cards_desc">Najwięcej fiszek</option>
                </select>
            </div>
        </div>
    </section>

    <p id="decks-status" class="catalog-status" role="status" aria-live="polite"></p>

    <div id="decks-results">
        <?php if ($decks === []): ?>
            <section class="card empty-state" aria-label="Brak talii">
                <h2 class="card-title">Brak talii</h2>
                <p class="card-meta">Utwórz pierwszą talię fiszek, aby zacząć naukę.</p>
                <div>
                    <a href="/decks/create" class="btn btn-primary">+ Utwórz pierwszą talię</a>
                </div>
            </section>
        <?php else: ?>
            <section class="deck-grid" aria-label="Lista talii">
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
                                    alt="Okładka talii <?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                    class="card-cover-img"
                                    loading="lazy"
                                >
                            </div>
                        <?php endif; ?>
                        <header class="card-tags">
                            <span class="badge"><?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge">Poziom <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge badge-status <?= $statusClass ?>"><?= htmlspecialchars($deck->getStatusLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                        </header>
                        <h2 class="card-title"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="card-meta">
                            <?= htmlspecialchars(Card::formatCount($cardsCount), ENT_QUOTES, 'UTF-8') ?><?php if ($isLoggedIn && $cardsCount > 0): ?> ·
                                <?php $dueCount = (int) ($dueCounts[$deckId] ?? 0); ?>
                                <span class="due-indicator <?= $dueCount > 0 ? 'due-indicator--pending' : 'due-indicator--done' ?>">
                                    <?= $dueCount > 0 ? $dueCount . ' do powtórki' : 'Na bieżąco' ?>
                                </span>
                            <?php endif; ?> ·
                            <?= htmlspecialchars($deck->getShortDescription(), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <a href="/decks/<?= $deckId ?>" class="btn btn-outline card-study-btn">Ucz się</a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>

    <nav class="pagination" aria-label="Podsumowanie listy">
        <span id="decks-count-info" class="pagination-info">Łącznie talii: <?= count($decks) ?></span>
    </nav>
</main>
