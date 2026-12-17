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
<main class="container main-content">
    <header class="page-header page-header-row">
        <div>
            <h1 class="page-title">Forum społecznościowe</h1>
            <p class="page-subtitle">Pytania językowe, wskazówki i dyskusje użytkowników</p>
        </div>
        <a href="/forum/create" class="btn btn-primary">+ Nowy wątek</a>
    </header>

    <form method="get" action="/forum" class="catalog-toolbar forum-toolbar" aria-label="Wyszukiwanie i filtrowanie wątków">
        <div class="search-wrapper">
            <input
                type="search"
                id="forum-search"
                name="q"
                class="search-input"
                placeholder="Szukaj wątków po tytule lub treści..."
                aria-label="Szukaj wątków po tytule lub treści"
                value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="filters-row">
            <div class="filters-left">
                <select id="forum-language-filter" name="language" class="filter-select" aria-label="Filtruj po języku">
                    <option value="">Wszystkie języki</option>
                    <?php foreach ($languages as $code => $label): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedLanguage === $code ? ' selected' : '' ?>>
                            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="forum-category-filter" name="category" class="filter-select" aria-label="Filtruj po kategorii">
                    <option value="">Wszystkie kategorie</option>
                    <?php foreach ($categories as $code => $label): ?>
                        <option value="<?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedCategory === $code ? ' selected' : '' ?>>
                            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filters-right forum-filters-right">
                <select id="forum-sort" name="sort" class="filter-select" aria-label="Sortowanie wątków">
                    <option value="newest"<?= $selectedSort === 'newest' ? ' selected' : '' ?>>Najnowsze</option>
                    <option value="popular"<?= $selectedSort === 'popular' ? ' selected' : '' ?>>Najwięcej głosów</option>
                    <option value="most_replied"<?= $selectedSort === 'most_replied' ? ' selected' : '' ?>>Najwięcej odpowiedzi</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Filtruj</button>
                <?php if ($hasActiveFilters): ?>
                    <a href="/forum" class="btn btn-outline btn-sm">Wyczyść</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($threads === []): ?>
        <section class="card empty-state" aria-label="Brak wątków">
            <?php if ($hasActiveFilters): ?>
                <h2 class="card-title">Brak wątków pasujących do filtrów</h2>
                <p class="card-meta">Zmień kryteria wyszukiwania lub wyczyść wybrane filtry.</p>
                <div>
                    <a href="/forum" class="btn btn-outline btn-sm">Wyczyść filtry</a>
                </div>
            <?php else: ?>
                <h2 class="card-title">Brak wątków na forum</h2>
                <p class="card-meta">Rozpocznij pierwszą dyskusję o gramatyce, słownictwie lub materiałach do nauki.</p>
                <div>
                    <a href="/forum/create" class="btn btn-primary">+ Utwórz pierwszy wątek</a>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="forum-thread-list" aria-label="Lista wątków forum">
            <?php foreach ($threads as $thread): ?>
                <?php /** @var ForumThread $thread */ ?>
                <?php $threadId = (int) $thread->getId(); ?>
                <article class="forum-thread-item">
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
                                <span class="role-badge admin">ADMIN</span>
                            <?php endif; ?>
                            <span>·</span>
                            <time class="post-time"><?= htmlspecialchars(ForumThread::formatRelativeTime($thread->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                        </div>

                        <div class="forum-thread-stats">
                            <span class="forum-stat-pill" aria-label="Liczba głosów: <?= $thread->getVotesCount() ?>">
                                ▲ <?= $thread->getVotesCount() ?>
                            </span>
                            <span class="forum-stat-pill">
                                <?= htmlspecialchars(ForumThread::formatReplyCount($thread->getRepliesCount()), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <nav class="pagination" aria-label="Podsumowanie wątków">
        <span class="pagination-info">Łącznie wątków: <?= count($threads) ?></span>
    </nav>
</main>
