<?php

use App\Model\Card;
use App\Model\CardProgress;
use App\Model\Deck;

/** @var Deck $deck */
/** @var list<Card> $cards */
/** @var array<int, CardProgress> $progressByCardId */
$cards = is_array($cards ?? null) ? $cards : [];
$progressByCardId = is_array($progressByCardId ?? null) ? $progressByCardId : [];
$canManage = !empty($canManage);
$deckId = (int) $deck->getId();
$totalCards = count($cards);
$dueCardsCount = isset($dueCardsCount) ? (int) $dueCardsCount : $totalCards;
$nextReviewLabel = is_string($nextReviewLabel ?? null) && $nextReviewLabel !== '' ? $nextReviewLabel : null;
$reviewCsrfToken = (string) ($reviewCsrfToken ?? '');
$firstCard = $cards[0] ?? null;
$firstDueCard = $firstCard;

foreach ($cards as $candidate) {
    $candidateProgress = $progressByCardId[(int) $candidate->getId()] ?? null;
    if ($candidateProgress === null || $candidateProgress->isDue()) {
        $firstDueCard = $candidate;
        break;
    }
}

$isCaughtUp = $totalCards > 0 && $dueCardsCount === 0;
$canPlayMatch = $totalCards >= 2;
$waveCount = $totalCards > 0 ? (int) ceil($totalCards / 6) : 0;
$cardsPayload = array_map(
    static function (Card $card) use ($progressByCardId): array {
        $cardId = (int) $card->getId();
        $progress = $progressByCardId[$cardId] ?? null;

        return [
            'id' => $cardId,
            'front' => $card->getFront(),
            'back' => $card->getBack(),
            'example' => $card->getExample(),
            'due' => $progress === null || $progress->isDue(),
            'repetitions' => $progress?->getRepetitions() ?? 0,
            'intervalDays' => $progress?->getIntervalDays() ?? 0,
            'nextReviewAt' => $progress?->getNextReviewAt()->format(DATE_ATOM),
        ];
    },
    $cards,
);

if ($totalCards === 0) {
    $initialProgressLabel = '(Brak fiszek)';
} elseif ($isCaughtUp) {
    $initialProgressLabel = '(Na bieżąco · 0 z ' . $totalCards . ' do powtórki)';
} else {
    $initialProgressLabel = '(Karta 1 z ' . $dueCardsCount . ' do powtórki)';
}
?>
<main class="container main-content">
    <div class="study-header">
        <div class="session-info">
            <a href="/decks" class="back-link">← Wróć do talii</a>
            <span>·</span>
            <strong><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></strong>
            <span id="study-progress"><?= htmlspecialchars($initialProgressLabel, ENT_QUOTES, 'UTF-8') ?></span>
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
            <button type="button" class="mode-btn active" data-mode-btn="flashcards" aria-pressed="true">Fiszki</button>
            <button type="button" class="mode-btn" data-mode-btn="match" aria-pressed="false">Dopasowywanie</button>
        </nav>
    </div>

    <div
        id="study-area"
        class="study-area"
        data-study-mode="flashcards"
        data-review-csrf-token="<?= htmlspecialchars($reviewCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
        <script type="application/json" id="deck-cards-data"><?= json_encode($cardsPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>

        <div id="flashcard-mode-panel" class="study-panel">
            <?php if ($firstCard instanceof Card && $firstDueCard instanceof Card): ?>
                <article id="study-flashcard" class="flashcard flashcard-interactive" aria-label="Fiszka"<?= $isCaughtUp ? ' hidden' : '' ?>>
                    <div class="flashcard-meta">
                        <span class="flashcard-category">
                            <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · Poziom <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span id="flashcard-side" class="flashcard-side-badge">Pojęcie</span>
                    </div>

                    <div class="flashcard-body">
                        <h1 id="flashcard-term" class="flashcard-term"><?= htmlspecialchars($firstDueCard->getFront(), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p id="flashcard-example" class="flashcard-example" hidden></p>
                    </div>

                    <button type="button" id="flip-card-btn" class="flip-prompt">Odwróć kartę (Spacja)</button>
                </article>

                <section id="rating-section" class="rating-section" aria-label="Ocena zapamiętania słówka"<?= $isCaughtUp ? ' hidden' : '' ?>>
                    <form id="rating-form" action="/decks/<?= $deckId ?>" method="post" class="rating-grid">
                        <button type="submit" name="rating" value="again" data-rating="again" class="btn-rate btn-rate-again" disabled>Powtórz (1)</button>
                        <button type="submit" name="rating" value="hard" data-rating="hard" class="btn-rate btn-rate-hard" disabled>Trudne (2)</button>
                        <button type="submit" name="rating" value="good" data-rating="good" class="btn-rate btn-rate-good" disabled>Dobre (3)</button>
                        <button type="submit" name="rating" value="easy" data-rating="easy" class="btn-rate btn-rate-easy" disabled>Łatwe (4)</button>
                    </form>
                </section>

                <p id="study-sync-status" class="study-sync-status" role="status" aria-live="polite" hidden></p>

                <article id="study-caught-up" class="flashcard study-summary" aria-label="Powtórki na dziś ukończone"<?= $isCaughtUp ? '' : ' hidden' ?>>
                    <span class="flashcard-category">Powtórki SRS</span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term">Wszystko na dziś powtórzone!</h1>
                        <p class="card-meta">
                            Wszystkie fiszki w tej talii są już zaplanowane na kolejne dni.<?php if ($nextReviewLabel !== null): ?> Najbliższa powtórka: <strong><?= htmlspecialchars($nextReviewLabel, ENT_QUOTES, 'UTF-8') ?></strong>.<?php endif; ?>
                        </p>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="practice-all-btn" class="btn btn-primary">Ćwicz całą talię mimo to</button>
                        <a href="/decks" class="btn btn-outline btn-sm">Wróć do talii</a>
                    </div>
                </article>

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
                        <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · Poziom <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($deck->getStatusLabel(), ENT_QUOTES, 'UTF-8') ?>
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

        <section id="match-game-section" class="match-section" aria-label="Minigra Dopasowywanie" hidden>
            <?php if (!$canPlayMatch): ?>
                <article id="match-too-few" class="flashcard match-card" aria-label="Za mało fiszek do gry">
                    <span class="flashcard-category">Minigra · Dopasowywanie</span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term">Za mało fiszek do gry</h1>
                        <p class="card-meta">Do gry w dopasowywanie potrzebne są co najmniej 2 fiszki w talii.</p>
                    </div>

                    <div class="summary-actions">
                        <button type="button" class="btn btn-outline btn-sm" data-switch-to-flashcards>Wróć do fiszek</button>
                        <?php if ($canManage): ?>
                            <a href="/decks/<?= $deckId ?>/edit" class="btn btn-primary">Dodaj fiszki w edycji</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php else: ?>
                <article id="match-start-screen" class="flashcard match-start-card" aria-label="Start minigry">
                    <span class="flashcard-category">Minigra · Dopasowywanie</span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term">Dopasuj pary pojęć</h1>
                        <p class="card-meta">
                            <?= htmlspecialchars(Card::formatCount($totalCards), ENT_QUOTES, 'UTF-8') ?><?php if ($waveCount > 1): ?> · <?= $waveCount ?> fale po maks. 6 par<?php endif; ?>
                        </p>

                        <fieldset class="match-mode-options">
                            <legend class="sr-only">Wybierz tryb czasu</legend>
                            <label class="match-mode-option">
                                <input type="radio" name="match_time_mode" value="timed" checked>
                                <span class="match-mode-option-body">
                                    <span class="match-mode-option-title">Szybka runda (2:00)</span>
                                    <span class="match-mode-option-desc">Odliczanie w dół — dopasuj wszystkie pary przed końcem czasu.</span>
                                </span>
                            </label>
                            <label class="match-mode-option">
                                <input type="radio" name="match_time_mode" value="untimed">
                                <span class="match-mode-option-body">
                                    <span class="match-mode-option-title">Bez limitu czasu</span>
                                    <span class="match-mode-option-desc">Czas leci do góry — ćwicz spokojnie we własnym tempie.</span>
                                </span>
                            </label>
                        </fieldset>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="match-start-btn" class="btn btn-primary">Rozpocznij grę</button>
                    </div>
                </article>

                <div id="match-play-screen" class="match-play-screen" hidden>
                    <div class="match-hud">
                        <div class="match-hud-metrics">
                            <div id="match-timer" class="match-hud-item match-hud-timer">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <span id="match-timer-value">02:00</span>
                            </div>
                            <div class="match-hud-item">
                                <span>Pary:</span>
                                <strong id="match-pairs-value">0 / <?= $totalCards ?></strong>
                                <span id="match-wave-badge" class="match-wave-badge" hidden></span>
                            </div>
                            <div class="match-hud-item">
                                <span>Błędy:</span>
                                <strong id="match-mistakes-value">0</strong>
                            </div>
                            <div class="match-hud-item">
                                <span>Celność:</span>
                                <strong id="match-accuracy-value">100%</strong>
                            </div>
                        </div>
                        <button type="button" id="match-reset-btn" class="btn btn-outline btn-sm match-reset-btn">Przerwij</button>
                    </div>

                    <div class="match-progress-track">
                        <div
                            id="match-progress-bar"
                            class="match-progress-bar"
                            role="progressbar"
                            aria-label="Postęp dopasowania par"
                            aria-valuemin="0"
                            aria-valuemax="<?= $totalCards ?>"
                            aria-valuenow="0"
                        ></div>
                    </div>

                    <p id="match-live-status" class="sr-only" role="status" aria-live="polite"></p>

                    <div class="match-board">
                        <div class="match-column">
                            <h2 class="match-column-title">Pojęcia</h2>
                            <div id="match-terms-col" class="match-tile-list" role="group" aria-label="Pojęcia"></div>
                        </div>
                        <div class="match-column">
                            <h2 class="match-column-title">Tłumaczenia</h2>
                            <div id="match-defs-col" class="match-tile-list" role="group" aria-label="Tłumaczenia"></div>
                        </div>
                    </div>
                </div>

                <article id="match-result-screen" class="flashcard study-summary match-result-card" aria-label="Wynik minigry" hidden>
                    <span id="match-result-eyebrow" class="flashcard-category">Podsumowanie minigry</span>

                    <div class="flashcard-body">
                        <h1 id="match-result-title" class="flashcard-term">Wszystkie pary dopasowane!</h1>
                        <p id="match-result-subtitle" class="card-meta"></p>

                        <div class="summary-stats">
                            <div class="summary-stat">
                                <span id="match-stat-time" class="summary-stat-value">00:00</span>
                                <span class="summary-stat-label">Czas</span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-pairs" class="summary-stat-value">0 / 0</span>
                                <span class="summary-stat-label">Dopasowane pary</span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-mistakes" class="summary-stat-value">0</span>
                                <span class="summary-stat-label">Błędy</span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-accuracy" class="summary-stat-value">100%</span>
                                <span class="summary-stat-label">Celność</span>
                            </div>
                        </div>

                        <p id="match-perfect-badge" class="match-perfect-badge" hidden>Bezbłędna runda!</p>

                        <section id="match-mistakes-box" class="match-mistakes-box" aria-labelledby="match-mistakes-heading" hidden>
                            <h2 id="match-mistakes-heading" class="match-mistakes-title">Słówka do powtórzenia</h2>
                            <ul id="match-mistakes-list" class="match-mistakes-list"></ul>
                        </section>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="match-replay-btn" class="btn btn-primary">Zagraj ponownie</button>
                        <button type="button" id="match-change-mode-btn" class="btn btn-outline btn-sm">Zmień tryb</button>
                        <button type="button" class="btn btn-outline btn-sm" data-switch-to-flashcards>Wróć do fiszek</button>
                    </div>
                </article>
            <?php endif; ?>
        </section>
    </div>
</main>
