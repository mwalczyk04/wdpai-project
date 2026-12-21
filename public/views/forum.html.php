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
$threadLanguageLabel = $translator->getLanguageLabel($thread->getLanguage());
$threadCategoryLabel = $translator->getCategoryLabel($thread->getCategory());
?>
<main
    id="main-content"
    tabindex="-1"
    class="container main-content"
    data-forum-thread
    data-vote-csrf-token="<?= htmlspecialchars($voteCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="forum-nav-bar">
        <nav class="breadcrumbs" aria-label="<?= htmlspecialchars($t('forum.breadcrumbs_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <a href="/forum"><?= htmlspecialchars($t('nav.forum'), ENT_QUOTES, 'UTF-8') ?></a>
            <span>&gt;</span>
            <span><?= htmlspecialchars($threadLanguageLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <span>&gt;</span>
            <span><?= htmlspecialchars($threadCategoryLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <a href="/forum" class="btn btn-outline btn-forum-sm"><?= htmlspecialchars($t('forum.back_to_forum'), ENT_QUOTES, 'UTF-8') ?></a>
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
                        <?= htmlspecialchars($thread->isAuthorAdmin() ? $t('common.role_admin') : $t('common.role_user'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span>·</span>
                    <time class="post-time"><?= htmlspecialchars($translator->formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                    <?php if ($thread->isEdited()): ?>
                        <span class="thread-edited-mark"><?= htmlspecialchars($t('forum.edited'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="forum-thread-badges">
                <?php if ($thread->isPinned()): ?>
                    <span class="badge forum-badge-pinned">
                        <i class="fa-solid fa-thumbtack" aria-hidden="true"></i> <?= htmlspecialchars($t('forum.pinned'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
                <?php if ($thread->isLocked()): ?>
                    <span class="badge forum-badge-locked">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i> <?= htmlspecialchars($t('forum.locked'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
                <span class="badge"><?= htmlspecialchars($threadLanguageLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="thread-tag"><?= htmlspecialchars($threadCategoryLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <h1 class="question-title"><?= htmlspecialchars($thread->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>

        <div class="post-body"><?= nl2br(htmlspecialchars($thread->getBody(), ENT_QUOTES, 'UTF-8')) ?></div>

        <footer class="thread-actions">
            <button
                type="button"
                class="btn-upvote<?= $thread->hasViewerVoted() ? ' is-voted' : '' ?>"
                data-vote-endpoint="/api/forum/threads/<?= $threadId ?>/vote"
                data-vote-label="<?= htmlspecialchars($t('forum.vote_thread_label'), ENT_QUOTES, 'UTF-8') ?>"
                aria-pressed="<?= $thread->hasViewerVoted() ? 'true' : 'false' ?>"
                aria-label="<?= htmlspecialchars($t('forum.vote_thread_aria', ['count' => $thread->getVotesCount()]), ENT_QUOTES, 'UTF-8') ?>"
            >▲ <?= $thread->getVotesCount() ?></button>

            <?php if ($isAdmin || $canManage): ?>
                <div class="thread-manage-actions">
                    <?php if ($isAdmin): ?>
                        <form method="post" action="/forum/<?= $threadId ?>/pin">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($moderateCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-forum-sm">
                                <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                                <?= htmlspecialchars($thread->isPinned() ? $t('forum.unpin') : $t('forum.pin'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </form>
                        <form method="post" action="/forum/<?= $threadId ?>/lock">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($moderateCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline btn-forum-sm">
                                <i class="fa-solid <?= $thread->isLocked() ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                                <?= htmlspecialchars($thread->isLocked() ? $t('forum.unlock') : $t('forum.lock'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canManage): ?>
                        <a href="/forum/<?= $threadId ?>/edit" class="btn btn-outline btn-forum-sm"><?= htmlspecialchars($t('common.edit'), ENT_QUOTES, 'UTF-8') ?></a>
                        <form
                            method="post"
                            action="/forum/<?= $threadId ?>/delete"
                            data-confirm="<?= htmlspecialchars($t('forum.delete_thread_confirm'), ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($deleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-danger-outline btn-forum-sm"><?= htmlspecialchars($t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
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

    <section class="replies-section" aria-label="<?= htmlspecialchars($t('forum.replies_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <h2 class="replies-heading"><?= htmlspecialchars($t('forum.replies_heading', ['count' => count($replies)]), ENT_QUOTES, 'UTF-8') ?></h2>

        <?php if ($replies === []): ?>
            <p class="card-meta forum-empty-replies"><?= htmlspecialchars($t('forum.replies_empty'), ENT_QUOTES, 'UTF-8') ?></p>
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
                                <?= htmlspecialchars($reply->isAuthorAdmin() ? $t('common.role_admin') : $t('common.role_user'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span>·</span>
                            <time class="post-time"><?= htmlspecialchars($translator->formatRelativeTime($reply->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                            <?php if ($reply->isEdited()): ?>
                                <span class="thread-edited-mark"><?= htmlspecialchars($t('forum.edited'), ENT_QUOTES, 'UTF-8') ?></span>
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
                                aria-label="<?= htmlspecialchars($t('forum.edit_reply_aria'), ENT_QUOTES, 'UTF-8') ?>"
                            ><?= htmlspecialchars($reply->getBody(), ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="reply-edit-actions">
                                <button type="button" class="btn btn-outline btn-forum-xs" data-reply-edit-cancel="<?= $replyId ?>"><?= htmlspecialchars($t('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                                <button type="submit" class="btn btn-primary btn-forum-xs"><?= htmlspecialchars($t('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <footer class="reply-footer">
                        <button
                            type="button"
                            class="btn-upvote<?= $reply->hasViewerVoted() ? ' is-voted' : '' ?>"
                            data-vote-endpoint="/api/forum/replies/<?= $replyId ?>/vote"
                            data-vote-label="<?= htmlspecialchars($t('forum.vote_reply_label'), ENT_QUOTES, 'UTF-8') ?>"
                            aria-pressed="<?= $reply->hasViewerVoted() ? 'true' : 'false' ?>"
                            aria-label="<?= htmlspecialchars($t('forum.vote_reply_aria', ['count' => $reply->getVotesCount()]), ENT_QUOTES, 'UTF-8') ?>"
                        >▲ <?= $reply->getVotesCount() ?></button>

                        <?php if ($canReply || $replyCanManage): ?>
                            <div class="reply-manage-actions">
                                <?php if ($canReply): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-forum-xs"
                                        data-reply-mention="<?= htmlspecialchars($reply->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>"
                                    ><?= htmlspecialchars($t('forum.reply_action'), ENT_QUOTES, 'UTF-8') ?></button>
                                <?php endif; ?>
                                <?php if ($replyCanEdit): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-forum-xs"
                                        data-reply-edit-toggle="<?= $replyId ?>"
                                    ><?= htmlspecialchars($t('common.edit'), ENT_QUOTES, 'UTF-8') ?></button>
                                <?php endif; ?>
                                <?php if ($replyCanManage): ?>
                                    <form
                                        method="post"
                                        action="/forum/replies/<?= $replyId ?>/delete"
                                        data-confirm="<?= htmlspecialchars($t('forum.delete_reply_confirm'), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($replyDeleteCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-forum-xs"><?= htmlspecialchars($t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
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
        <section class="reply-editor-box" aria-label="<?= htmlspecialchars($t('forum.your_reply_heading'), ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="replies-heading"><?= htmlspecialchars($t('forum.your_reply_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($thread->isLocked() && $isAdmin): ?>
                <p class="card-meta forum-locked-admin-note"><?= htmlspecialchars($t('forum.locked_admin_note'), ENT_QUOTES, 'UTF-8') ?></p>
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
                    placeholder="<?= htmlspecialchars($t('forum.reply_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="<?= htmlspecialchars($t('forum.reply_aria'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= htmlspecialchars($replyDraft, ENT_QUOTES, 'UTF-8') ?></textarea>
                <div class="editor-actions">
                    <button type="submit" class="btn btn-primary"><?= htmlspecialchars($t('forum.reply_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </section>
    <?php elseif ($user === null): ?>
        <section class="forum-notice-box" aria-label="<?= htmlspecialchars($t('forum.login_notice_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <p class="card-meta">
                <a href="/login" class="auth-link"><?= htmlspecialchars($t('forum.login_notice_prefix'), ENT_QUOTES, 'UTF-8') ?></a><?= htmlspecialchars($t('forum.login_notice_suffix'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </section>
    <?php else: ?>
        <section class="forum-notice-box" aria-label="<?= htmlspecialchars($t('forum.locked_notice_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <p class="card-meta"><?= htmlspecialchars($t('forum.locked_notice'), ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    <?php endif; ?>
</main>
