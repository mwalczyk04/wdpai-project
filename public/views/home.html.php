<?php

use App\Model\Deck;
use App\Model\ForumThread;
use App\Model\User;

$recentDecks = is_array($recentDecks ?? null) ? $recentDecks : [];
$cardCounts = is_array($cardCounts ?? null) ? $cardCounts : [];
$dueCounts = is_array($dueCounts ?? null) ? $dueCounts : [];
$recentThreads = is_array($recentThreads ?? null) ? $recentThreads : [];
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$isLoggedIn = $user !== null;

$primaryDeck = null;
if ($isLoggedIn) {
    foreach ($recentDecks as $candidate) {
        if ($candidate instanceof Deck && (int) ($dueCounts[(int) $candidate->getId()] ?? 0) > 0) {
            $primaryDeck = $candidate;
            break;
        }
    }
}
if ($primaryDeck === null) {
    foreach ($recentDecks as $candidate) {
        if ($candidate instanceof Deck && $candidate->getStatus() === 'published') {
            $primaryDeck = $candidate;
            break;
        }
    }
}
if ($primaryDeck === null && isset($recentDecks[0]) && $recentDecks[0] instanceof Deck) {
    $primaryDeck = $recentDecks[0];
}

$primaryStudyUrl = $primaryDeck instanceof Deck ? '/decks/' . (int) $primaryDeck->getId() : '/decks/create';
$primaryStudyLabel = $primaryDeck instanceof Deck
    ? $t('home.cta_start_review')
    : $t('home.cta_create_first_deck');

$minigameDeck = null;
foreach ($recentDecks as $candidate) {
    if ($candidate instanceof Deck && $candidate->getStatus() === 'published' && (int) ($cardCounts[(int) $candidate->getId()] ?? 0) >= 2) {
        $minigameDeck = $candidate;
        break;
    }
}
if ($minigameDeck === null) {
    foreach ($recentDecks as $candidate) {
        if ($candidate instanceof Deck && (int) ($cardCounts[(int) $candidate->getId()] ?? 0) >= 2) {
            $minigameDeck = $candidate;
            break;
        }
    }
}
$minigameUrl = $minigameDeck instanceof Deck ? '/decks/' . (int) $minigameDeck->getId() . '?mode=match' : '/decks';
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <?php if ($isLoggedIn): ?>
        <section class="hero-card" aria-labelledby="welcome-heading">
            <span class="hero-tag"><?= htmlspecialchars($t('home.hero_tag_user'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 id="welcome-heading" class="hero-title"><?= htmlspecialchars($t('home.hero_greeting', ['name' => $user->getName()]), ENT_QUOTES, 'UTF-8') ?></h1>
            <div>
                <a href="<?= htmlspecialchars($primaryStudyUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary"><?= htmlspecialchars($primaryStudyLabel, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </section>
    <?php else: ?>
        <section class="hero-card" aria-labelledby="welcome-heading">
            <span class="hero-tag"><?= htmlspecialchars($t('home.hero_tag_guest'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 id="welcome-heading" class="hero-title"><?= htmlspecialchars($t('home.hero_title_guest'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('home.hero_desc_guest'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="hero-actions">
                <a href="/login" class="btn btn-primary"><?= htmlspecialchars($t('nav.login'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="/register" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('nav.register'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </section>
    <?php endif; ?>

    <section aria-labelledby="decks-heading">
        <header class="section-header">
            <h2 id="decks-heading" class="section-title"><?= htmlspecialchars($isLoggedIn ? $t('home.section_your_decks') : $t('home.section_featured_decks'), ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($isLoggedIn): ?>
                <a href="/decks/create" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('home.create_deck_btn'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php else: ?>
                <a href="/decks" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('home.browse_all_btn'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </header>

        <?php if ($recentDecks === []): ?>
            <article class="card empty-state">
                <h3 class="card-title"><?= htmlspecialchars($isLoggedIn ? $t('home.empty_user_title') : $t('home.empty_guest_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="card-meta"><?= htmlspecialchars($isLoggedIn ? $t('home.empty_user_desc') : $t('home.empty_guest_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <div>
                    <a href="<?= $isLoggedIn ? '/decks/create' : '/register' ?>" class="btn btn-primary"><?= htmlspecialchars($isLoggedIn ? $t('home.create_deck_btn') : $t('nav.register'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </article>
        <?php else: ?>
            <div class="deck-grid">
                <?php foreach ($recentDecks as $deck): ?>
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
                            <div class="card-tag-actions">
                                <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($translator->getStatusLabel($status), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isLoggedIn && $deck->canBeManagedBy($user)): ?>
                                    <a
                                        href="/decks/<?= $deckId ?>/edit"
                                        class="card-edit-link"
                                        aria-label="<?= htmlspecialchars($t('common.edit_deck_aria', ['title' => $deck->getTitle()]), ENT_QUOTES, 'UTF-8') ?>"
                                        title="<?= htmlspecialchars($t('common.edit_deck_title'), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </header>
                        <h3 class="card-title"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3>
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
            </div>
        <?php endif; ?>
    </section>

    <div class="bottom-grid">
        <section class="card" aria-labelledby="game-heading">
            <h2 id="game-heading" class="card-title"><?= htmlspecialchars($t('home.minigame_title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="card-meta"><?= htmlspecialchars($t('home.minigame_desc'), ENT_QUOTES, 'UTF-8') ?></p>
            <div>
                <a href="<?= htmlspecialchars($isLoggedIn ? $minigameUrl : '/decks', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary"><?= htmlspecialchars($isLoggedIn ? $t('home.minigame_cta_user') : $t('home.minigame_cta_guest'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </section>

        <section class="card" aria-labelledby="forum-heading">
            <h2 id="forum-heading" class="card-title"><?= htmlspecialchars($t('home.forum_title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($recentThreads === []): ?>
                <p class="card-meta"><?= htmlspecialchars($t('home.forum_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <div>
                    <a href="/forum" class="btn btn-outline btn-auto"><?= htmlspecialchars($t('home.forum_cta'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            <?php else: ?>
                <ul class="forum-preview-list">
                    <?php foreach ($recentThreads as $thread): ?>
                        <?php /** @var ForumThread $thread */ ?>
                        <li>
                            <a href="/forum/<?= (int) $thread->getId() ?>" class="forum-link"><?= htmlspecialchars($thread->getTitle(), ENT_QUOTES, 'UTF-8') ?></a>
                            <small class="forum-preview-meta">
                                <?= htmlspecialchars($translator->formatReplyCount($thread->getRepliesCount()), ENT_QUOTES, 'UTF-8') ?> ·
                                <?= htmlspecialchars($translator->formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</main>
