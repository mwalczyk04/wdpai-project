<?php

use App\Model\ForumReply;
use App\Model\ForumThread;
use App\Model\User;

/** @var ForumThread $thread */
/** @var list<ForumReply> $replies */
$replies = is_array($replies ?? null) ? $replies : [];
$canManage = !empty($canManage);
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$threadId = (int) $thread->getId();
$deleteCsrfToken = (string) ($deleteCsrfToken ?? '');
?>
<main class="container main-content">
    <div class="forum-nav-bar">
        <nav class="breadcrumbs" aria-label="Ścieżka nawigacji">
            <a href="/forum">Forum</a>
            <span>&gt;</span>
            <span><?= htmlspecialchars($thread->getLanguageLabel(), ENT_QUOTES, 'UTF-8') ?></span>
            <span>&gt;</span>
            <span><?= htmlspecialchars($thread->getCategoryLabel(), ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <a href="/forum" class="btn btn-outline btn-forum-sm">← Wróć do forum</a>
    </div>

    <article class="thread-card">
        <div class="thread-card-top">
            <div class="author-meta">
                <span class="author-avatar<?= $thread->isAuthorAdmin() ? ' admin' : '' ?>">
                    <?= htmlspecialchars($thread->getAuthorInitials(), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <div class="author-info">
                    <span class="author-name"><?= htmlspecialchars($thread->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="role-badge<?= $thread->isAuthorAdmin() ? ' admin' : '' ?>">
                        <?= $thread->isAuthorAdmin() ? 'ADMIN' : 'Użytkownik' ?>
                    </span>
                    <span>·</span>
                    <time class="post-time"><?= htmlspecialchars(ForumThread::formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                    <?php if ($thread->isEdited()): ?>
                        <span class="thread-edited-mark">(edytowano)</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="forum-thread-badges">
                <?php if ($thread->isPinned()): ?>
                    <span class="badge forum-badge-pinned">
                        <i class="fa-solid fa-thumbtack" aria-hidden="true"></i> Przypięty
                    </span>
                <?php endif; ?>
                <?php if ($thread->isLocked()): ?>
                    <span class="badge forum-badge-locked">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i> Zamknięty
                    </span>
                <?php endif; ?>
                <span class="badge"><?= htmlspecialchars($thread->getLanguageLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="thread-tag"><?= htmlspecialchars($thread->getCategoryLabel(), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <h1 class="question-title"><?= htmlspecialchars($thread->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>

        <div class="post-body"><?= nl2br(htmlspecialchars($thread->getBody(), ENT_QUOTES, 'UTF-8')) ?></div>

        <footer class="thread-actions">
            <button
                type="button"
                class="btn-upvote<?= $thread->hasViewerVoted() ? ' is-voted' : '' ?>"
                aria-label="Liczba głosów na wątek: <?= $thread->getVotesCount() ?>"
                disabled
            >▲ <?= $thread->getVotesCount() ?></button>

            <?php if ($canManage): ?>
                <div class="thread-manage-actions">
                    <a href="/forum/<?= $threadId ?>/edit" class="btn btn-outline btn-forum-sm">Edytuj</a>
                    <form method="post" action="/forum/<?= $threadId ?>/delete">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($deleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-danger-outline btn-forum-sm">Usuń</button>
                    </form>
                </div>
            <?php endif; ?>
        </footer>
    </article>

    <section class="replies-section" aria-label="Odpowiedzi">
        <h2 class="replies-heading">Odpowiedzi (<?= count($replies) ?>)</h2>

        <?php if ($replies === []): ?>
            <p class="card-meta forum-empty-replies">Brak odpowiedzi w tym wątku.</p>
        <?php else: ?>
            <?php foreach ($replies as $reply): ?>
                <?php /** @var ForumReply $reply */ ?>
                <article class="reply-card" id="reply-<?= (int) $reply->getId() ?>">
                    <div class="author-meta">
                        <span class="author-avatar<?= $reply->isAuthorAdmin() ? ' admin' : '' ?>">
                            <?= htmlspecialchars($reply->getAuthorInitials(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <div class="author-info">
                            <span class="author-name"><?= htmlspecialchars($reply->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="role-badge<?= $reply->isAuthorAdmin() ? ' admin' : '' ?>">
                                <?= $reply->isAuthorAdmin() ? 'ADMIN' : 'Użytkownik' ?>
                            </span>
                            <span>·</span>
                            <time class="post-time"><?= htmlspecialchars($reply->getFormattedTime(), ENT_QUOTES, 'UTF-8') ?></time>
                            <?php if ($reply->isEdited()): ?>
                                <span class="thread-edited-mark">(edytowano)</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="post-body"><?= nl2br(htmlspecialchars($reply->getBody(), ENT_QUOTES, 'UTF-8')) ?></div>

                    <footer class="reply-footer">
                        <button
                            type="button"
                            class="btn-upvote<?= $reply->hasViewerVoted() ? ' is-voted' : '' ?>"
                            aria-label="Liczba głosów na odpowiedź: <?= $reply->getVotesCount() ?>"
                            disabled
                        >▲ <?= $reply->getVotesCount() ?></button>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($user === null): ?>
        <section class="forum-notice-box" aria-label="Informacja o logowaniu">
            <p class="card-meta">
                <a href="/login" class="auth-link">Zaloguj się</a>, aby dodać odpowiedź lub zagłosować w tym wątku.
            </p>
        </section>
    <?php elseif (!$thread->canReceiveRepliesFrom($user)): ?>
        <section class="forum-notice-box" aria-label="Wątek zamknięty">
            <p class="card-meta">Ten wątek został zamknięty przez administratora.</p>
        </section>
    <?php endif; ?>
</main>
