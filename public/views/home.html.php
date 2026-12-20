<?php

use App\Model\Card;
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
$primaryStudyLabel = $primaryDeck instanceof Deck ? 'Rozpocznij powtórkę →' : 'Utwórz pierwszą talię →';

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
<main class="container main-content">
    <?php if ($isLoggedIn): ?>
        <section class="hero-card" aria-labelledby="welcome-heading">
            <span class="hero-tag">Pulpit nauki</span>
            <h1 id="welcome-heading" class="hero-title">Cześć <?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?>, gotowy do nauki?</h1>
            <div>
                <a href="<?= htmlspecialchars($primaryStudyUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary"><?= htmlspecialchars($primaryStudyLabel, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </section>
    <?php else: ?>
        <section class="hero-card" aria-labelledby="welcome-heading">
            <span class="hero-tag">Nauka języków obcych</span>
            <h1 id="welcome-heading" class="hero-title">Fiszki, powtórki i minigra słówkowa w jednym miejscu</h1>
            <p>Zaloguj się lub załóż darmowe konto, aby tworzyć własne talie fiszek i zapisywać postępy powtórek.</p>
            <div class="hero-actions">
                <a href="/login" class="btn btn-primary">Zaloguj się</a>
                <a href="/register" class="btn btn-outline btn-sm">Zarejestruj się</a>
            </div>
        </section>
    <?php endif; ?>

    <section aria-labelledby="decks-heading">
        <header class="section-header">
            <h2 id="decks-heading" class="section-title"><?= $isLoggedIn ? 'Twoje talie' : 'Polecane talie' ?></h2>
            <?php if ($isLoggedIn): ?>
                <a href="/decks/create" class="btn btn-outline btn-auto">+ Utwórz talię</a>
            <?php else: ?>
                <a href="/decks" class="btn btn-outline btn-auto">Przeglądaj wszystkie →</a>
            <?php endif; ?>
        </header>

        <?php if ($recentDecks === []): ?>
            <article class="card empty-state">
                <h3 class="card-title"><?= $isLoggedIn ? 'Brak zapisanych talii' : 'Brak opublikowanych talii' ?></h3>
                <p class="card-meta"><?= $isLoggedIn ? 'Utwórz pierwszą talię, aby pojawiła się na Twoim pulpicie.' : 'Załóż konto i utwórz pierwszą publiczną talię fiszek.' ?></p>
                <div>
                    <a href="<?= $isLoggedIn ? '/decks/create' : '/register' ?>" class="btn btn-primary"><?= $isLoggedIn ? '+ Utwórz talię' : 'Zarejestruj się' ?></a>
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
                                    alt="Okładka talii <?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                    class="card-cover-img"
                                    loading="lazy"
                                >
                            </div>
                        <?php endif; ?>
                        <header class="card-tags">
                            <span class="badge"><?= htmlspecialchars($deck->getLanguageCode(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge">Poziom <?= htmlspecialchars($deck->getCefrLevel(), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="card-tag-actions">
                                <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($deck->getStatusLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isLoggedIn && $deck->canBeManagedBy($user)): ?>
                                    <a
                                        href="/decks/<?= $deckId ?>/edit"
                                        class="card-edit-link"
                                        aria-label="Edytuj talię <?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                        title="Edytuj talię"
                                    >
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </header>
                        <h3 class="card-title"><?= htmlspecialchars($deck->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3>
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
            </div>
        <?php endif; ?>
    </section>

    <div class="bottom-grid">
        <section class="card" aria-labelledby="game-heading">
            <h2 id="game-heading" class="card-title">Szybka minigra</h2>
            <p class="card-meta">Dopasuj pary słówek i ich znaczeń w 2-minutowej rundzie.</p>
            <div>
                <a href="<?= htmlspecialchars($isLoggedIn ? $minigameUrl : '/decks', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary"><?= $isLoggedIn ? 'Zagraj rundę' : 'Zobacz talie' ?></a>
            </div>
        </section>

        <section class="card" aria-labelledby="forum-heading">
            <h2 id="forum-heading" class="card-title">Aktywność na forum</h2>
            <?php if ($recentThreads === []): ?>
                <p class="card-meta">Brak wątków na forum.</p>
                <div>
                    <a href="/forum" class="btn btn-outline btn-auto">Przejdź do forum →</a>
                </div>
            <?php else: ?>
                <ul class="forum-preview-list">
                    <?php foreach ($recentThreads as $thread): ?>
                        <?php /** @var ForumThread $thread */ ?>
                        <li>
                            <a href="/forum/<?= (int) $thread->getId() ?>" class="forum-link"><?= htmlspecialchars($thread->getTitle(), ENT_QUOTES, 'UTF-8') ?></a>
                            <small class="forum-preview-meta">
                                <?= htmlspecialchars(ForumThread::formatReplyCount($thread->getRepliesCount()), ENT_QUOTES, 'UTF-8') ?> ·
                                <?= htmlspecialchars(ForumThread::formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</main>
