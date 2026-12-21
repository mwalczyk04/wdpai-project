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
    $initialProgressLabel = $t('deck.progress_empty');
} elseif ($isCaughtUp) {
    $initialProgressLabel = $t('deck.progress_caught_up', ['total' => $totalCards]);
} else {
    $initialProgressLabel = $t('deck.progress_initial', ['due' => $dueCardsCount]);
}
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <div class="study-header">
        <div class="session-info">
            <a href="/decks" class="back-link"><?= htmlspecialchars($t('deck.back_to_decks'), ENT_QUOTES, 'UTF-8') ?></a>
            <span>·</span>
            <strong><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></strong>
            <span id="study-progress"><?= htmlspecialchars($initialProgressLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($canManage): ?>
                <a
                    href="/decks/<?= $deckId ?>/edit"
                    class="session-edit-link"
                    aria-label="<?= htmlspecialchars($t('common.edit_deck_aria', ['title' => $deck->getTitle()]), ENT_QUOTES, 'UTF-8') ?>"
                    title="<?= htmlspecialchars($t('common.edit_deck_title'), ENT_QUOTES, 'UTF-8') ?>"
                >
                    <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>

        <nav class="mode-switch" aria-label="<?= htmlspecialchars($t('deck.mode_switch_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <button type="button" class="mode-btn active" data-mode-btn="flashcards" aria-pressed="true"><?= htmlspecialchars($t('deck.mode_flashcards'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" class="mode-btn" data-mode-btn="match" aria-pressed="false"><?= htmlspecialchars($t('deck.mode_match'), ENT_QUOTES, 'UTF-8') ?></button>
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
                <article id="study-flashcard" class="flashcard flashcard-interactive" aria-label="<?= htmlspecialchars($t('deck.flashcard_aria'), ENT_QUOTES, 'UTF-8') ?>"<?= $isCaughtUp ? ' hidden' : '' ?>>
                    <div class="flashcard-meta">
                        <span class="flashcard-category">
                            <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($t('common.level', ['level' => $deck->getCefrLevel()]), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span id="flashcard-side" class="flashcard-side-badge"><?= htmlspecialchars($t('deck.side_term'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="flashcard-body">
                        <h1 id="flashcard-term" class="flashcard-term"><?= htmlspecialchars($firstDueCard->getFront(), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p id="flashcard-example" class="flashcard-example" hidden></p>
                    </div>

                    <button type="button" id="flip-card-btn" class="flip-prompt"><?= htmlspecialchars($t('deck.flip_prompt'), ENT_QUOTES, 'UTF-8') ?></button>
                </article>

                <section id="rating-section" class="rating-section" aria-label="<?= htmlspecialchars($t('deck.rating_aria'), ENT_QUOTES, 'UTF-8') ?>"<?= $isCaughtUp ? ' hidden' : '' ?>>
                    <form id="rating-form" action="/decks/<?= $deckId ?>" method="post" class="rating-grid">
                        <button type="submit" name="rating" value="again" data-rating="again" class="btn-rate btn-rate-again" disabled><?= htmlspecialchars($t('deck.rate_again_key'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="submit" name="rating" value="hard" data-rating="hard" class="btn-rate btn-rate-hard" disabled><?= htmlspecialchars($t('deck.rate_hard_key'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="submit" name="rating" value="good" data-rating="good" class="btn-rate btn-rate-good" disabled><?= htmlspecialchars($t('deck.rate_good_key'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="submit" name="rating" value="easy" data-rating="easy" class="btn-rate btn-rate-easy" disabled><?= htmlspecialchars($t('deck.rate_easy_key'), ENT_QUOTES, 'UTF-8') ?></button>
                    </form>
                </section>

                <p id="study-sync-status" class="study-sync-status" role="status" aria-live="polite" hidden></p>

                <article id="study-caught-up" class="flashcard study-summary" aria-label="<?= htmlspecialchars($t('deck.caught_up_aria'), ENT_QUOTES, 'UTF-8') ?>"<?= $isCaughtUp ? '' : ' hidden' ?>>
                    <span class="flashcard-category"><?= htmlspecialchars($t('deck.caught_up_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term"><?= htmlspecialchars($t('deck.caught_up_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="card-meta">
                            <?= htmlspecialchars($t('deck.caught_up_desc'), ENT_QUOTES, 'UTF-8') ?><?php if ($nextReviewLabel !== null): ?> <?= htmlspecialchars($t('deck.caught_up_next'), ENT_QUOTES, 'UTF-8') ?> <strong><?= htmlspecialchars($nextReviewLabel, ENT_QUOTES, 'UTF-8') ?></strong>.<?php endif; ?>
                        </p>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="practice-all-btn" class="btn btn-primary"><?= htmlspecialchars($t('deck.practice_all'), ENT_QUOTES, 'UTF-8') ?></button>
                        <a href="/decks" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('deck.return_decks'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                </article>

                <article id="study-summary" class="flashcard study-summary" aria-label="<?= htmlspecialchars($t('deck.summary_aria'), ENT_QUOTES, 'UTF-8') ?>" hidden>
                    <span class="flashcard-category"><?= htmlspecialchars($t('deck.summary_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term"><?= htmlspecialchars($t('deck.summary_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p id="summary-meta" class="card-meta"></p>

                        <div class="summary-stats">
                            <div class="summary-stat">
                                <span id="stat-again" class="summary-stat-value">0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.rate_again'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="stat-hard" class="summary-stat-value">0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.rate_hard'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="stat-good" class="summary-stat-value">0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.rate_good'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="stat-easy" class="summary-stat-value">0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.rate_easy'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="restart-session-btn" class="btn btn-primary"><?= htmlspecialchars($t('deck.restart_deck'), ENT_QUOTES, 'UTF-8') ?></button>
                        <a href="/decks" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('deck.return_decks'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                </article>
            <?php else: ?>
                <article class="flashcard" aria-label="<?= htmlspecialchars($t('deck.info_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="flashcard-category">
                        <?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($t('common.level', ['level' => $deck->getCefrLevel()]), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($translator->getStatusLabel($deck->getStatus()), ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="card-meta"><?= htmlspecialchars($t('deck.empty_cards_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <?php if ($canManage): ?>
                        <a href="/decks/<?= $deckId ?>/edit" class="flip-prompt"><?= htmlspecialchars($t('deck.add_cards_edit'), ENT_QUOTES, 'UTF-8') ?></a>
                    <?php else: ?>
                        <a href="/decks" class="flip-prompt"><?= htmlspecialchars($t('deck.back_to_catalog'), ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endif; ?>
                </article>
            <?php endif; ?>
        </div>

        <section id="match-game-section" class="match-section" aria-label="<?= htmlspecialchars($t('deck.match_section_aria'), ENT_QUOTES, 'UTF-8') ?>" hidden>
            <?php if (!$canPlayMatch): ?>
                <article id="match-too-few" class="flashcard match-card" aria-label="<?= htmlspecialchars($t('deck.match_too_few_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="flashcard-category"><?= htmlspecialchars($t('deck.match_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term"><?= htmlspecialchars($t('deck.match_too_few_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="card-meta"><?= htmlspecialchars($t('deck.match_too_few_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="summary-actions">
                        <button type="button" class="btn btn-outline btn-sm" data-switch-to-flashcards><?= htmlspecialchars($t('deck.match_back_flashcards'), ENT_QUOTES, 'UTF-8') ?></button>
                        <?php if ($canManage): ?>
                            <a href="/decks/<?= $deckId ?>/edit" class="btn btn-primary"><?= htmlspecialchars($t('deck.add_cards_edit'), ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php else: ?>
                <article id="match-start-screen" class="flashcard match-start-card" aria-label="<?= htmlspecialchars($t('deck.match_start_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="flashcard-category"><?= htmlspecialchars($t('deck.match_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>

                    <div class="flashcard-body">
                        <h1 class="flashcard-term"><?= htmlspecialchars($t('deck.match_start_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="card-meta">
                            <?= htmlspecialchars($translator->formatCardCount($totalCards), ENT_QUOTES, 'UTF-8') ?><?php if ($waveCount > 1): ?> · <?= htmlspecialchars($t('deck.match_waves_suffix', ['waves' => $waveCount]), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        </p>

                        <fieldset class="match-mode-options">
                            <legend class="sr-only"><?= htmlspecialchars($t('deck.match_time_mode_legend'), ENT_QUOTES, 'UTF-8') ?></legend>
                            <label class="match-mode-option">
                                <input type="radio" name="match_time_mode" value="timed" checked>
                                <span class="match-mode-option-body">
                                    <span class="match-mode-option-title"><?= htmlspecialchars($t('deck.match_mode_timed_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="match-mode-option-desc"><?= htmlspecialchars($t('deck.match_mode_timed_desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </label>
                            <label class="match-mode-option">
                                <input type="radio" name="match_time_mode" value="untimed">
                                <span class="match-mode-option-body">
                                    <span class="match-mode-option-title"><?= htmlspecialchars($t('deck.match_mode_untimed_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="match-mode-option-desc"><?= htmlspecialchars($t('deck.match_mode_untimed_desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </label>
                        </fieldset>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="match-start-btn" class="btn btn-primary"><?= htmlspecialchars($t('deck.match_start_btn'), ENT_QUOTES, 'UTF-8') ?></button>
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
                                <span><?= htmlspecialchars($t('deck.match_pairs'), ENT_QUOTES, 'UTF-8') ?></span>
                                <strong id="match-pairs-value">0 / <?= $totalCards ?></strong>
                                <span id="match-wave-badge" class="match-wave-badge" hidden></span>
                            </div>
                            <div class="match-hud-item">
                                <span><?= htmlspecialchars($t('deck.match_mistakes'), ENT_QUOTES, 'UTF-8') ?></span>
                                <strong id="match-mistakes-value">0</strong>
                            </div>
                            <div class="match-hud-item">
                                <span><?= htmlspecialchars($t('deck.match_accuracy'), ENT_QUOTES, 'UTF-8') ?></span>
                                <strong id="match-accuracy-value">100%</strong>
                            </div>
                        </div>
                        <button type="button" id="match-reset-btn" class="btn btn-outline btn-sm match-reset-btn"><?= htmlspecialchars($t('deck.match_abort'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>

                    <div class="match-progress-track">
                        <div
                            id="match-progress-bar"
                            class="match-progress-bar"
                            role="progressbar"
                            aria-label="<?= htmlspecialchars($t('deck.match_progress_aria'), ENT_QUOTES, 'UTF-8') ?>"
                            aria-valuemin="0"
                            aria-valuemax="<?= $totalCards ?>"
                            aria-valuenow="0"
                        ></div>
                    </div>

                    <p id="match-live-status" class="sr-only" role="status" aria-live="polite"></p>

                    <div class="match-board">
                        <div class="match-column">
                            <h2 class="match-column-title"><?= htmlspecialchars($t('deck.match_col_terms'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <div id="match-terms-col" class="match-tile-list" role="group" aria-label="<?= htmlspecialchars($t('deck.match_col_terms'), ENT_QUOTES, 'UTF-8') ?>"></div>
                        </div>
                        <div class="match-column">
                            <h2 class="match-column-title"><?= htmlspecialchars($t('deck.match_col_defs'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <div id="match-defs-col" class="match-tile-list" role="group" aria-label="<?= htmlspecialchars($t('deck.match_col_defs'), ENT_QUOTES, 'UTF-8') ?>"></div>
                        </div>
                    </div>
                </div>

                <article id="match-result-screen" class="flashcard study-summary match-result-card" aria-label="<?= htmlspecialchars($t('deck.match_result_aria'), ENT_QUOTES, 'UTF-8') ?>" hidden>
                    <span id="match-result-eyebrow" class="flashcard-category"><?= htmlspecialchars($t('deck.match_result_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>

                    <div class="flashcard-body">
                        <h1 id="match-result-title" class="flashcard-term"><?= htmlspecialchars($t('deck.match_result_title_win'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p id="match-result-subtitle" class="card-meta"></p>

                        <div class="summary-stats">
                            <div class="summary-stat">
                                <span id="match-stat-time" class="summary-stat-value">00:00</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.match_stat_time'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-pairs" class="summary-stat-value">0 / 0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.match_stat_pairs'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-mistakes" class="summary-stat-value">0</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.match_stat_mistakes'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="summary-stat">
                                <span id="match-stat-accuracy" class="summary-stat-value">100%</span>
                                <span class="summary-stat-label"><?= htmlspecialchars($t('deck.match_stat_accuracy'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <p id="match-perfect-badge" class="match-perfect-badge" hidden><?= htmlspecialchars($t('deck.match_perfect'), ENT_QUOTES, 'UTF-8') ?></p>

                        <section id="match-mistakes-box" class="match-mistakes-box" aria-labelledby="match-mistakes-heading" hidden>
                            <h2 id="match-mistakes-heading" class="match-mistakes-title"><?= htmlspecialchars($t('deck.match_mistakes_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <ul id="match-mistakes-list" class="match-mistakes-list"></ul>
                        </section>
                    </div>

                    <div class="summary-actions">
                        <button type="button" id="match-replay-btn" class="btn btn-primary"><?= htmlspecialchars($t('deck.match_replay'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="button" id="match-change-mode-btn" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('deck.match_change_mode'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button type="button" class="btn btn-outline btn-sm" data-switch-to-flashcards><?= htmlspecialchars($t('deck.match_back_flashcards'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </article>
            <?php endif; ?>
        </section>
    </div>
</main>
