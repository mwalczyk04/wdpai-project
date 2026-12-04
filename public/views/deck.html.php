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
            <span>(<?= $totalCards > 0 ? 'Karta 1 z ' . $totalCards : 'Brak fiszek' ?>)</span>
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
            <button type="button" class="mode-btn active">Fiszki</button>
            <button type="button" class="mode-btn">Dopasowywanie</button>
        </nav>
    </div>

    <div class="study-area">
        <?php if ($firstCard instanceof Card): ?>
            <article class="flashcard" aria-label="Fiszka">
                <span class="flashcard-category">
                    <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · Level <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?>
                </span>

                <div class="flashcard-body">
                    <h1 class="flashcard-term"><?= htmlspecialchars($firstCard->getFront(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($firstCard->hasExample()): ?>
                        <p class="flashcard-example"><?= htmlspecialchars((string) $firstCard->getExample(), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <button type="button" class="flip-prompt">Odwróć kartę (Spacja)</button>
            </article>

            <section class="rating-section" aria-label="Ocena zapamiętania słówka">
                <form action="/decks/<?= $deckId ?>" method="post" class="rating-grid">
                    <button type="submit" name="rating" value="again" class="btn-rate btn-rate-again">Powtórz (1)</button>
                    <button type="submit" name="rating" value="hard" class="btn-rate btn-rate-hard">Trudne (2)</button>
                    <button type="submit" name="rating" value="good" class="btn-rate btn-rate-good">Dobre (3)</button>
                    <button type="submit" name="rating" value="easy" class="btn-rate btn-rate-easy">Łatwe (4)</button>
                </form>
            </section>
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
