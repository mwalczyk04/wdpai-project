(() => {
    'use strict';

    const t = (key, params) => (window.VocabI18n ? window.VocabI18n.t(key, params) : key);
    const catalog = document.querySelector('[data-decks-catalog]');
    if (!catalog) {
        return;
    }

    const endpoint = catalog.dataset.endpoint || '/api/decks';
    const searchInput = document.getElementById('deck-search');
    const languageSelect = document.getElementById('deck-language-filter');
    const sortSelect = document.getElementById('deck-sort');
    const levelButtons = catalog.querySelectorAll('.level-btn');
    const statusEl = document.getElementById('decks-status');
    const resultsEl = document.getElementById('decks-results');
    const countInfoEl = document.getElementById('decks-count-info');

    if (!searchInput || !languageSelect || !sortSelect || !resultsEl || !countInfoEl) {
        return;
    }

    let selectedLevel = '';
    let searchTimer = null;
    let activeController = null;

    const STATUS_CLASSES = {
        published: 'badge-status-published',
        draft: 'badge-status-draft',
        archived: 'badge-status-archived',
    };

    const setStatus = (message, isError = false) => {
        if (!statusEl) {
            return;
        }
        statusEl.textContent = message;
        statusEl.classList.toggle('is-error', isError);
    };

    const createBadge = (text, extraClass = '') => {
        const badge = document.createElement('span');
        badge.className = extraClass ? 'badge ' + extraClass : 'badge';
        badge.textContent = text;
        return badge;
    };

    const createDeckCard = (deck) => {
        const article = document.createElement('article');
        article.className = 'card';

        if (typeof deck.coverPath === 'string' && deck.coverPath.startsWith('/uploads/covers/')) {
            const cover = document.createElement('div');
            cover.className = 'card-cover';

            const img = document.createElement('img');
            img.src = deck.coverPath;
            img.alt = t('js.catalog.cover_alt', { title: String(deck.title || '') });
            img.className = 'card-cover-img';
            img.loading = 'lazy';

            cover.append(img);
            article.append(cover);
        }

        const header = document.createElement('header');
        header.className = 'card-tags';

        const statusClass = STATUS_CLASSES[deck.status] || '';
        const statusClasses = statusClass ? 'badge-status ' + statusClass : 'badge-status';

        header.append(
            createBadge(String(deck.languageCode || '')),
            createBadge(t('js.catalog.level', { level: String(deck.cefrLevel || '') })),
            createBadge(String(deck.statusLabel || ''), statusClasses),
        );

        const titleEl = document.createElement('h2');
        titleEl.className = 'card-title';
        titleEl.textContent = String(deck.title || '');

        const metaEl = document.createElement('p');
        metaEl.className = 'card-meta';
        metaEl.append(document.createTextNode(String(deck.cardsCountLabel || t('js.catalog.cards_fallback'))));

        if (deck.dueCount !== null && deck.dueCount !== undefined && Number(deck.cardsCount) > 0) {
            const dueCount = Number(deck.dueCount);
            const dueSpan = document.createElement('span');
            dueSpan.className = 'due-indicator ' + (dueCount > 0 ? 'due-indicator--pending' : 'due-indicator--done');
            dueSpan.textContent = dueCount > 0
                ? t('js.catalog.due_count', { count: dueCount })
                : t('js.catalog.caught_up');
            metaEl.append(document.createTextNode(' · '), dueSpan);
        }

        metaEl.append(document.createTextNode(' · ' + String(deck.shortDescription || t('js.catalog.no_description'))));

        const studyLink = document.createElement('a');
        studyLink.href = String(deck.url || '/decks');
        studyLink.className = 'btn btn-outline card-study-btn';
        studyLink.textContent = t('js.catalog.study');

        article.append(header, titleEl, metaEl, studyLink);
        return article;
    };

    const renderEmptyState = () => {
        const section = document.createElement('section');
        section.className = 'card empty-state';
        section.setAttribute('aria-label', t('js.catalog.empty_aria'));

        const heading = document.createElement('h2');
        heading.className = 'card-title';
        heading.textContent = t('js.catalog.empty_title');

        const description = document.createElement('p');
        description.className = 'card-meta';
        description.textContent = t('js.catalog.empty_desc');

        const actions = document.createElement('div');
        const resetBtn = document.createElement('button');
        resetBtn.type = 'button';
        resetBtn.className = 'btn btn-outline btn-sm';
        resetBtn.textContent = t('js.catalog.clear_filters');
        resetBtn.addEventListener('click', resetFilters);
        actions.appendChild(resetBtn);

        section.append(heading, description, actions);
        resultsEl.replaceChildren(section);
    };

    const renderDecks = (decks) => {
        countInfoEl.textContent = t('js.catalog.total_count', { count: decks.length });

        if (decks.length === 0) {
            renderEmptyState();
            return;
        }

        const grid = document.createElement('section');
        grid.className = 'deck-grid';
        grid.setAttribute('aria-label', t('js.catalog.list_aria'));
        grid.append(...decks.map(createDeckCard));
        resultsEl.replaceChildren(grid);
    };

    const buildQueryString = () => {
        const params = new URLSearchParams();
        const query = searchInput.value.trim();

        if (query !== '') {
            params.set('q', query);
        }
        if (languageSelect.value !== '') {
            params.set('language', languageSelect.value);
        }
        if (selectedLevel !== '') {
            params.set('level', selectedLevel);
        }
        if (sortSelect.value !== '' && sortSelect.value !== 'newest') {
            params.set('sort', sortSelect.value);
        }

        const encoded = params.toString();
        return encoded !== '' ? '?' + encoded : '';
    };

    const fetchDecks = async () => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        setStatus(t('js.catalog.searching'));

        try {
            const response = await fetch(endpoint + buildQueryString(), {
                headers: { Accept: 'application/json' },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error(t('js.catalog.fetch_error', { status: response.status }));
            }

            const payload = await response.json();
            const decks = Array.isArray(payload.data) ? payload.data : [];
            renderDecks(decks);
            setStatus('');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            setStatus(error.message || t('js.catalog.connection_error'), true);
        }
    };

    const syncLevelButtons = () => {
        for (const button of levelButtons) {
            const isSelected = (button.dataset.level || '') === selectedLevel;
            button.classList.toggle('active', isSelected);
            button.setAttribute('aria-pressed', String(isSelected));
        }
    };

    function resetFilters() {
        searchInput.value = '';
        languageSelect.value = '';
        selectedLevel = '';
        sortSelect.value = 'newest';
        syncLevelButtons();
        fetchDecks();
    }

    searchInput.addEventListener('input', () => {
        if (searchTimer !== null) {
            window.clearTimeout(searchTimer);
        }
        searchTimer = window.setTimeout(fetchDecks, 250);
    });

    languageSelect.addEventListener('change', fetchDecks);
    sortSelect.addEventListener('change', fetchDecks);

    for (const button of levelButtons) {
        button.addEventListener('click', () => {
            selectedLevel = button.dataset.level || '';
            syncLevelButtons();
            fetchDecks();
        });
    }
})();
