<?php

use App\Model\Card;
use App\Model\Deck;

$decks = is_array($decks ?? null) ? $decks : [];
$cardCounts = is_array($cardCounts ?? null) ? $cardCounts : [];
$errors = is_array($errors ?? null) ? $errors : [];
?>
<main class="container main-content">
    <header class="page-header page-header-row">
        <div>
            <h1 class="page-title">Przeglądaj talie</h1>
            <p class="page-subtitle">Odkrywaj kolekcje fiszek do nauki języków</p>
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
            <input type="search" placeholder="Szukaj talii po słowie kluczowym..." class="search-input" aria-label="Szukaj talii po słowie kluczowym">
        </div>

        <div class="filters-row">
            <div class="filters-left">
                <select class="filter-select" aria-label="Wybierz język">
                    <option value="">Wszystkie języki</option>
                    <option value="es">Hiszpański</option>
                    <option value="en">Angielski</option>
                    <option value="de">Niemiecki</option>
                    <option value="it">Włoski</option>
                    <option value="fr">Francuski</option>
                </select>

                <div class="level-group" role="group" aria-label="Filtruj po poziomie trudności">
                    <button type="button" class="level-btn active">Wszystkie</button>
                    <button type="button" class="level-btn">A1</button>
                    <button type="button" class="level-btn">A2</button>
                    <button type="button" class="level-btn">B1</button>
                    <button type="button" class="level-btn">B2</button>
                </div>
            </div>

            <div class="filters-right">
                <select class="filter-select" aria-label="Sortowanie">
                    <option value="popular">Najpopularniejsze</option>
                    <option value="newest">Najnowsze</option>
                    <option value="alphabetical">Alfabetycznie</option>
                </select>
            </div>
        </div>
    </section>

    <?php if ($decks === []): ?>
        <section class="card empty-state" aria-label="Brak talii">
            <h2 class="card-title">Brak zapisanych talii w bazie</h2>
            <p class="card-meta">Utwórz pierwszą talię fiszek, aby zapisać ją w PostgreSQL.</p>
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
                    <header class="card-tags">
                        <span class="badge"><?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge">Level <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge badge-status <?= $statusClass ?>"><?= htmlspecialchars($deck->getStatusLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                    </header>
                    <h2 class="card-title"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="card-meta">
                        <?= htmlspecialchars(Card::formatCount($cardsCount), ENT_QUOTES, 'UTF-8') ?> ·
                        <?= htmlspecialchars($deck->getShortDescription(), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <a href="/decks/<?= $deckId ?>" class="btn btn-outline card-study-btn">Ucz się</a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <nav class="pagination" aria-label="Podsumowanie listy">
        <span class="pagination-info">Łącznie talii: <?= count($decks) ?></span>
    </nav>
</main>
