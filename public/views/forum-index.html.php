<?php

use App\Model\ForumThread;

$threads = is_array($threads ?? null) ? $threads : [];
$filters = is_array($filters ?? null) ? $filters : [];
$languages = is_array($languages ?? null) ? $languages : ForumThread::ALLOWED_LANGUAGES;
$categories = is_array($categories ?? null) ? $categories : ForumThread::ALLOWED_CATEGORIES;

$query = (string) ($filters['q'] ?? '');
$selectedLanguage = (string) ($filters['language'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedSort = (string) ($filters['sort'] ?? 'newest');
$hasActiveFilters = $query !== '' || $selectedLanguage !== '' || $selectedCategory !== '' || $selectedSort !== 'newest';
?>
<main id="main-content" tabindex="-1" class="container main-content">
    <header class="page-header page-header-row">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($t('forum.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars($t('forum.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="/forum/create" class="btn btn-primary"><?= htmlspecialchars($t('forum.new_thread_btn'), ENT_QUOTES, 'UTF-8') ?></a>
    </header>

    <form method="get" action="/forum" class="catalog-toolbar forum-toolbar" aria-label="<?= htmlspecialchars($t('forum.toolbar_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="search-wrapper">
            <input
                type="search"
                id="forum-search"
                name="q"
                class="search-input"
                placeholder="<?= htmlspecialchars($t('forum.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                aria-label="<?= htmlspecialchars($t('forum.search_aria'), ENT_QUOTES, 'UTF-8') ?>"
                value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="filters-row">
            <div class="filters-left">
                <select id="forum-language-filter" name="language" class="filter-select" aria-label="<?= htmlspecialchars($t('forum.lang_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value=""><?= htmlspecialchars($t('forum.all_languages'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (array_keys($languages) as $code): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedLanguage === $code ? ' selected' : '' ?>>
                            <?= htmlspecialchars($translator->getLanguageLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="forum-category-filter" name="category" class="filter-select" aria-label="<?= htmlspecialchars($t('forum.cat_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value=""><?= htmlspecialchars($t('forum.all_categories'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (array_keys($categories) as $code): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedCategory === $code ? ' selected' : '' ?>>
                            <?= htmlspecialchars($translator->getCategoryLabel((string) $code), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filters-right forum-filters-right">
                <select id="forum-sort" name="sort" class="filter-select" aria-label="<?= htmlspecialchars($t('forum.sort_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value="newest"<?= $selectedSort === 'newest' ? ' selected' : '' ?>><?= htmlspecialchars($t('forum.sort_newest'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="popular"<?= $selectedSort === 'popular' ? ' selected' : '' ?>><?= htmlspecialchars($t('forum.sort_popular'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="most_replied"<?= $selectedSort === 'most_replied' ? ' selected' : '' ?>><?= htmlspecialchars($t('forum.sort_most_replied'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if ($hasActiveFilters): ?>
                    <a href="/forum" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('common.clear'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($threads === []): ?>
        <section class="card empty-state" aria-label="<?= htmlspecialchars($t('forum.empty_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($hasActiveFilters): ?>
                <h2 class="card-title"><?= htmlspecialchars($t('forum.empty_filtered_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="card-meta"><?= htmlspecialchars($t('forum.empty_filtered_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <div>
                    <a href="/forum" class="btn btn-outline btn-sm"><?= htmlspecialchars($t('common.clear_filters'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            <?php else: ?>
                <h2 class="card-title"><?= htmlspecialchars($t('forum.empty_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="card-meta"><?= htmlspecialchars($t('forum.empty_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <div>
                    <a href="/forum/create" class="btn btn-primary"><?= htmlspecialchars($t('forum.empty_cta'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="forum-thread-list" aria-label="<?= htmlspecialchars($t('forum.list_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($threads as $thread): ?>
                <?php /** @var ForumThread $thread */ ?>
                <?php $threadId = (int) $thread->getId(); ?>
                <article class="forum-thread-item">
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
                        <span class="badge"><?= htmlspecialchars($translator->getLanguageLabel($thread->getLanguage()), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="thread-tag"><?= htmlspecialchars($translator->getCategoryLabel($thread->getCategory()), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <h2 class="forum-thread-title">
                        <a href="/forum/<?= $threadId ?>" class="forum-thread-link">
                            <?= htmlspecialchars($thread->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </h2>

                    <p class="forum-thread-excerpt"><?= htmlspecialchars($thread->getExcerpt(), ENT_QUOTES, 'UTF-8') ?></p>

                    <footer class="forum-thread-footer">
                        <div class="author-info">
                            <span class="author-avatar forum-avatar-sm<?= $thread->isAuthorAdmin() ? ' admin' : '' ?>">
                                <?= htmlspecialchars($thread->getAuthorInitials(), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="author-name"><?= htmlspecialchars($thread->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($thread->isAuthorAdmin()): ?>
                                <span class="role-badge admin"><?= htmlspecialchars($t('common.role_admin'), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <span>·</span>
                            <time class="post-time"><?= htmlspecialchars($translator->formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                        </div>

                        <div class="forum-thread-stats">
                            <span class="forum-stat-pill" aria-label="<?= htmlspecialchars($t('forum.votes_aria', ['count' => $thread->getVotesCount()]), ENT_QUOTES, 'UTF-8') ?>">
                                ▲ <?= $thread->getVotesCount() ?>
                            </span>
                            <span class="forum-stat-pill">
                                <?= htmlspecialchars($translator->formatReplyCount($thread->getRepliesCount()), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <nav class="pagination" aria-label="<?= htmlspecialchars($t('forum.summary_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <span class="pagination-info"><?= htmlspecialchars($t('forum.total_threads', ['count' => count($threads)]), ENT_QUOTES, 'UTF-8') ?></span>
    </nav>
</main>
