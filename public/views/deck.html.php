<?php

use App\Model\Card;
use App\Model\Deck;

/** @var Deck $deck */
/** @var list<Card> $cards */
$cards = is_array($cards ?? null) ? $cards : [];
$canManage = !empty($canManage);
$deckId = (int) $deck->getId();
$totalCards = count($cards);
$firstCard = $cards[0] ?? null;
?>
<main class="container main-content">
    <div class="study-header">
        <div class="session-info">
            <a href="/decks" class="back-link">← Wróć do talii</a>
            <span>·</span>
            <strong><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></strong>
            <span id="study-progress">(<?= $totalCards > 0 ? 'Karta 1 z ' . $totalCards : 'Brak fiszek' ?>)</span>
            <?php if ($canManage): ?>
                <a
                    href="/decks/<?= $deckId ?>/edit"
                    class="session-edit-link"
                    aria-label="Edytuj talię <?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                    title="Edytuj talię"
                >
                    <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>

        <nav class="mode-switch" aria-label="Tryb nauki">
            <button type="button" class="mode-btn active" aria-pressed="true">Fiszki</button>
            <button type="button" class="mode-btn" disabled>Dopasowywanie</button>
        </nav>
    </div>

    <div class="study-area">
        <?php if ($firstCard instanceof Card): ?>
            <?php
            $cardsPayload = array_map(
                static fn (Card $card): array => [
                    'id' => (int) $card->getId(),
                    'front' => $card->getFront(),
                    'back' => $card->getBack(),
                    'example' => $card->getExample(),
                ],
                $cards,
            );
            ?>
            <script type="application/json" id="deck-cards-data"><?= json_encode($cardsPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>

            <article id="study-flashcard" class="flashcard flashcard-interactive" aria-label="Fiszka">
                <div class="flashcard-meta">
                    <span class="flashcard-category">
                        <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · Level <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span id="flashcard-side" class="flashcard-side-badge">Pojęcie</span>
                </div>

                <div class="flashcard-body">
                    <h1 id="flashcard-term" class="flashcard-term"><?= htmlspecialchars($firstCard->getFront(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p id="flashcard-example" class="flashcard-example" hidden></p>
                </div>

                <button type="button" id="flip-card-btn" class="flip-prompt">Odwróć kartę (Spacja)</button>
            </article>

            <section id="rating-section" class="rating-section" aria-label="Ocena zapamiętania słówka">
                <form id="rating-form" action="/decks/<?= $deckId ?>" method="post" class="rating-grid">
                    <button type="submit" name="rating" value="again" data-rating="again" class="btn-rate btn-rate-again" disabled>Powtórz (1)</button>
                    <button type="submit" name="rating" value="hard" data-rating="hard" class="btn-rate btn-rate-hard" disabled>Trudne (2)</button>
                    <button type="submit" name="rating" value="good" data-rating="good" class="btn-rate btn-rate-good" disabled>Dobre (3)</button>
                    <button type="submit" name="rating" value="easy" data-rating="easy" class="btn-rate btn-rate-easy" disabled>Łatwe (4)</button>
                </form>
            </section>

            <article id="study-summary" class="flashcard study-summary" aria-label="Podsumowanie sesji" hidden>
                <span class="flashcard-category">Podsumowanie sesji</span>

                <div class="flashcard-body">
                    <h1 class="flashcard-term">Sesja ukończona!</h1>
                    <p id="summary-meta" class="card-meta"></p>

                    <div class="summary-stats">
                        <div class="summary-stat">
                            <span id="stat-again" class="summary-stat-value">0</span>
                            <span class="summary-stat-label">Powtórz</span>
                        </div>
                        <div class="summary-stat">
                            <span id="stat-hard" class="summary-stat-value">0</span>
                            <span class="summary-stat-label">Trudne</span>
                        </div>
                        <div class="summary-stat">
                            <span id="stat-good" class="summary-stat-value">0</span>
                            <span class="summary-stat-label">Dobre</span>
                        </div>
                        <div class="summary-stat">
                            <span id="stat-easy" class="summary-stat-value">0</span>
                            <span class="summary-stat-label">Łatwe</span>
                        </div>
                    </div>
                </div>

                <div class="summary-actions">
                    <button type="button" id="restart-session-btn" class="btn btn-primary">Powtórz talię</button>
                    <a href="/decks" class="btn btn-outline btn-sm">Wróć do talii</a>
                </div>
            </article>
        <?php else: ?>
            <article class="flashcard" aria-label="Informacje o talii">
                <span class="flashcard-category">
                    <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · Level <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($deck->getStatusLabel(), ENT_QUOTES, 'UTF-8') ?>
                </span>

                <div class="flashcard-body">
                    <h1 class="flashcard-term"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="card-meta">Ta talia nie ma jeszcze żadnych fiszek.</p>
                </div>

                <?php if ($canManage): ?>
                    <a href="/decks/<?= $deckId ?>/edit" class="flip-prompt">Dodaj fiszki w edycji</a>
                <?php else: ?>
                    <a href="/decks" class="flip-prompt">Wróć do katalogu talii</a>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </div>
</main>
