<?php

use App\Model\ForumReply;
use App\Model\ForumThread;
use App\Model\User;

/** @var ForumThread $thread */
/** @var list<ForumReply> $replies */
$replies = is_array($replies ?? null) ? $replies : [];
$canManage = !empty($canManage);
$isAdmin = !empty($isAdmin);
$canReply = !empty($canReply);
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$threadId = (int) $thread->getId();
$deleteCsrfToken = (string) ($deleteCsrfToken ?? '');
$moderateCsrfToken = (string) ($moderateCsrfToken ?? '');
$replyCreateCsrfToken = (string) ($replyCreateCsrfToken ?? '');
$replyEditCsrfToken = (string) ($replyEditCsrfToken ?? '');
$replyDeleteCsrfToken = (string) ($replyDeleteCsrfToken ?? '');
$voteCsrfToken = (string) ($voteCsrfToken ?? '');
$replyError = is_string($replyError ?? null) && $replyError !== '' ? $replyError : null;
$replyDraft = (string) ($replyDraft ?? '');
?>
<main
    class="container main-content"
    data-forum-thread
    data-vote-csrf-token="<?= htmlspecialchars($voteCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
>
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

    <p id="forum-vote-status" class="forum-vote-status" role="status" aria-live="polite" hidden></p>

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
                data-vote-endpoint="/api/forum/threads/<?= $threadId ?>/vote"
                data-vote-label="wątek"
                aria-pressed="<?= $thread->hasViewerVoted() ? 'true' : 'false' ?>"
                aria-label="Zagłosuj na wątek (głosów: <?= $thread->getVotesCount() ?>)"
            >▲ <?= $thread->getVotesCount() ?></button>

            <?php if ($isAdmin || $canManage): ?>
                <div class="thread-manage-actions">
                    <?php if ($isAdmin): ?>
                        <form method="post" action="/forum/<?= $threadId ?>/pin">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($moderateCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-forum-sm">
                                <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                                <?= $thread->isPinned() ? 'Odepnij' : 'Przypnij' ?>
                            </button>
                        </form>
                        <form method="post" action="/forum/<?= $threadId ?>/lock">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($moderateCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-forum-sm">
                                <i class="fa-solid <?= $thread->isLocked() ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                                <?= $thread->isLocked() ? 'Otwórz' : 'Zamknij' ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canManage): ?>
                        <a href="/forum/<?= $threadId ?>/edit" class="btn btn-outline btn-forum-sm">Edytuj</a>
                        <form
                            method="post"
                            action="/forum/<?= $threadId ?>/delete"
                            data-confirm="Czy na pewno chcesz usunąć ten wątek wraz ze wszystkimi odpowiedziami?"
                        >
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($deleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-danger-outline btn-forum-sm">Usuń</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </footer>
    </article>

    <?php if ($replyError !== null): ?>
        <div class="form-errors" role="alert">
            <?= htmlspecialchars($replyError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="replies-section" aria-label="Odpowiedzi">
        <h2 class="replies-heading">Odpowiedzi (<?= count($replies) ?>)</h2>

        <?php if ($replies === []): ?>
            <p class="card-meta forum-empty-replies">Brak odpowiedzi w tym wątku.</p>
        <?php else: ?>
            <?php foreach ($replies as $reply): ?>
                <?php /** @var ForumReply $reply */ ?>
                <?php
                $replyId = (int) $reply->getId();
                $replyCanManage = $reply->canBeManagedBy($user);
                $replyCanEdit = $replyCanManage && (!$thread->isLocked() || $isAdmin);
                ?>
                <article class="reply-card" id="reply-<?= $replyId ?>">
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

                    <div id="reply-body-<?= $replyId ?>" class="post-body"><?= nl2br(htmlspecialchars($reply->getBody(), ENT_QUOTES, 'UTF-8')) ?></div>

                    <?php if ($replyCanEdit): ?>
                        <form
                            id="reply-edit-form-<?= $replyId ?>"
                            class="reply-edit-form"
                            method="post"
                            action="/forum/replies/<?= $replyId ?>/edit"
                            hidden
                        >
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($replyEditCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <textarea
                                name="body"
                                class="reply-textarea reply-edit-textarea"
                                minlength="2"
                                maxlength="3000"
                                required
                                aria-label="Edytuj treść odpowiedzi"
                            ><?= htmlspecialchars($reply->getBody(), ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="reply-edit-actions">
                                <button type="button" class="btn btn-outline btn-forum-xs" data-reply-edit-cancel="<?= $replyId ?>">Anuluj</button>
                                <button type="submit" class="btn btn-primary btn-forum-xs">Zapisz</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <footer class="reply-footer">
                        <button
                            type="button"
                            class="btn-upvote<?= $reply->hasViewerVoted() ? ' is-voted' : '' ?>"
                            data-vote-endpoint="/api/forum/replies/<?= $replyId ?>/vote"
                            data-vote-label="odpowiedź"
                            aria-pressed="<?= $reply->hasViewerVoted() ? 'true' : 'false' ?>"
                            aria-label="Zagłosuj na odpowiedź (głosów: <?= $reply->getVotesCount() ?>)"
                        >▲ <?= $reply->getVotesCount() ?></button>

                        <?php if ($canReply || $replyCanManage): ?>
                            <div class="reply-manage-actions">
                                <?php if ($canReply): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-forum-xs"
                                        data-reply-mention="<?= htmlspecialchars($reply->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>"
                                    >Odpowiedz</button>
                                <?php endif; ?>
                                <?php if ($replyCanEdit): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-forum-xs"
                                        data-reply-edit-toggle="<?= $replyId ?>"
                                    >Edytuj</button>
                                <?php endif; ?>
                                <?php if ($replyCanManage): ?>
                                    <form
                                        method="post"
                                        action="/forum/replies/<?= $replyId ?>/delete"
                                        data-confirm="Czy na pewno chcesz usunąć tę odpowiedź?"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($replyDeleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-forum-xs">Usuń</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($canReply): ?>
        <section class="reply-editor-box" aria-label="Twoja odpowiedź">
            <h2 class="replies-heading">Twoja odpowiedź</h2>
            <?php if ($thread->isLocked() && $isAdmin): ?>
                <p class="card-meta forum-locked-admin-note">Wątek zamknięty — jako administrator nadal możesz dodać odpowiedź.</p>
            <?php endif; ?>
            <form method="post" action="/forum/<?= $threadId ?>/replies" class="forum-field">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($replyCreateCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <textarea
                    id="reply-body"
                    name="body"
                    class="reply-textarea"
                    minlength="2"
                    maxlength="3000"
                    required
                    placeholder="Napisz swoją odpowiedź..."
                    aria-label="Treść odpowiedzi"
                ><?= htmlspecialchars($replyDraft, ENT_QUOTES, 'UTF-8') ?></textarea>
                <div class="editor-actions">
                    <button type="submit" class="btn btn-primary">Opublikuj odpowiedź</button>
                </div>
            </form>
        </section>
    <?php elseif ($user === null): ?>
        <section class="forum-notice-box" aria-label="Informacja o logowaniu">
            <p class="card-meta">
                <a href="/login" class="auth-link">Zaloguj się</a>, aby dodać odpowiedź lub zagłosować w tym wątku.
            </p>
        </section>
    <?php else: ?>
        <section class="forum-notice-box" aria-label="Wątek zamknięty">
            <p class="card-meta">Ten wątek został zamknięty przez administratora.</p>
        </section>
    <?php endif; ?>
</main>
