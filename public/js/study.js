(() => {
    'use strict';

    const RATING_BY_KEY = {
        '1': 'again',
        '2': 'hard',
        '3': 'good',
        '4': 'easy',
    };

    function parseCardsData() {
        const dataEl = document.getElementById('deck-cards-data');
        if (!dataEl) {
            return [];
        }

        try {
            const parsed = JSON.parse(dataEl.textContent || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            console.error('Błąd odczytu danych fiszek:', error);
            return [];
        }
    }

    function formatDuration(startedAt) {
        const totalSeconds = Math.max(0, Math.floor((new Date().getTime() - startedAt.getTime()) / 1000));
        const minutes = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
        const seconds = String(totalSeconds % 60).padStart(2, '0');
        return minutes + ':' + seconds;
    }

    function initModeSwitcher() {
        const studyArea = document.getElementById('study-area');
        const flashcardPanel = document.getElementById('flashcard-mode-panel');
        const matchSection = document.getElementById('match-game-section');
        const progressEl = document.getElementById('study-progress');
        const modeButtons = document.querySelectorAll('[data-mode-btn]');

        if (!studyArea || !flashcardPanel || !matchSection || modeButtons.length === 0) {
            return;
        }

        const setMode = (mode, updateUrl) => {
            const normalized = mode === 'match' ? 'match' : 'flashcards';
            studyArea.dataset.studyMode = normalized;
            flashcardPanel.hidden = normalized !== 'flashcards';
            matchSection.hidden = normalized !== 'match';

            if (progressEl) {
                progressEl.hidden = normalized === 'match';
            }

            for (const btn of modeButtons) {
                const isCurrent = btn.dataset.modeBtn === normalized;
                btn.classList.toggle('active', isCurrent);
                btn.setAttribute('aria-pressed', String(isCurrent));
            }

            if (updateUrl && window.history && typeof window.history.replaceState === 'function') {
                const url = new URL(window.location.href);
                if (normalized === 'match') {
                    url.searchParams.set('mode', 'match');
                } else {
                    url.searchParams.delete('mode');
                }
                window.history.replaceState(null, '', url.pathname + url.search + url.hash);
            }

            studyArea.dispatchEvent(new CustomEvent('study:modechange', {
                detail: { mode: normalized },
            }));
        };

        for (const btn of modeButtons) {
            btn.addEventListener('click', () => {
                setMode(btn.dataset.modeBtn || 'flashcards', true);
            });
        }

        studyArea.addEventListener('click', (event) => {
            if (event.target.closest('[data-switch-to-flashcards]')) {
                setMode('flashcards', true);
            }
        });

        const params = new URLSearchParams(window.location.search);
        const initialMode = params.get('mode') === 'match' ? 'match' : 'flashcards';
        setMode(initialMode, false);
    }

    function initFlashcardStudy() {
        const cards = parseCardsData();
        const studyArea = document.getElementById('study-area');
        const flashcardEl = document.getElementById('study-flashcard');
        const ratingSectionEl = document.getElementById('rating-section');
        const ratingFormEl = document.getElementById('rating-form');
        const summaryEl = document.getElementById('study-summary');

        if (cards.length === 0 || !flashcardEl || !ratingSectionEl || !ratingFormEl || !summaryEl) {
            return;
        }

        const progressEl = document.getElementById('study-progress');
        const sideBadgeEl = document.getElementById('flashcard-side');
        const termEl = document.getElementById('flashcard-term');
        const exampleEl = document.getElementById('flashcard-example');
        const flipBtn = document.getElementById('flip-card-btn');
        const restartBtn = document.getElementById('restart-session-btn');
        const summaryMetaEl = document.getElementById('summary-meta');
        const ratingButtons = ratingFormEl.querySelectorAll('.btn-rate');
        const statEls = {
            again: document.getElementById('stat-again'),
            hard: document.getElementById('stat-hard'),
            good: document.getElementById('stat-good'),
            easy: document.getElementById('stat-easy'),
        };

        const totalCards = cards.length;
        let queue = [];
        let completedCount = 0;
        let isFlipped = false;
        let hasFlippedCurrentCard = false;
        let sessionFinished = false;
        let startedAt = new Date();
        let repeatedIds = new Set();
        let stats = { again: 0, hard: 0, good: 0, easy: 0 };

        const setRatingsEnabled = (enabled) => {
            for (const btn of ratingButtons) {
                btn.disabled = !enabled;
            }
        };

        const renderProgress = () => {
            if (!progressEl) {
                return;
            }

            if (sessionFinished) {
                progressEl.textContent = '(Ukończono ' + totalCards + ' z ' + totalCards + ')';
                return;
            }

            const currentIndex = Math.min(completedCount + 1, totalCards);
            const currentCard = queue[0];
            const isRepeat = currentCard && repeatedIds.has(currentCard.id);
            progressEl.textContent = isRepeat
                ? '(Powtórka · ' + currentIndex + ' z ' + totalCards + ')'
                : '(Karta ' + currentIndex + ' z ' + totalCards + ')';
        };

        const renderCurrentCard = () => {
            const card = queue[0];
            if (!card) {
                return;
            }

            flashcardEl.hidden = false;
            ratingSectionEl.hidden = false;
            summaryEl.hidden = true;
            flashcardEl.classList.toggle('is-flipped', isFlipped);

            if (sideBadgeEl) {
                const sideText = isFlipped ? 'Tłumaczenie' : 'Pojęcie';
                sideBadgeEl.textContent = repeatedIds.has(card.id)
                    ? sideText + ' · Powtórka'
                    : sideText;
            }

            if (termEl) {
                termEl.textContent = isFlipped ? String(card.back || '') : String(card.front || '');
            }

            if (exampleEl) {
                const exampleText = isFlipped && card.example ? String(card.example).trim() : '';
                exampleEl.textContent = exampleText;
                exampleEl.hidden = exampleText === '';
            }

            setRatingsEnabled(hasFlippedCurrentCard);
            renderProgress();
        };

        const showSummary = () => {
            sessionFinished = true;
            flashcardEl.hidden = true;
            ratingSectionEl.hidden = true;
            summaryEl.hidden = false;
            setRatingsEnabled(false);
            renderProgress();

            if (summaryMetaEl) {
                summaryMetaEl.textContent = 'Przećwiczono ' + totalCards + ' fiszek w czasie ' + formatDuration(startedAt) + '.';
            }

            for (const key of Object.keys(statEls)) {
                if (statEls[key]) {
                    statEls[key].textContent = String(stats[key]);
                }
            }
        };

        const flipCard = () => {
            if (sessionFinished || queue.length === 0) {
                return;
            }

            isFlipped = !isFlipped;
            hasFlippedCurrentCard = true;
            renderCurrentCard();
        };

        const rateCurrentCard = (rating) => {
            if (sessionFinished || !hasFlippedCurrentCard || queue.length === 0) {
                return;
            }

            if (!Object.prototype.hasOwnProperty.call(stats, rating)) {
                return;
            }

            stats[rating] += 1;
            const currentCard = queue.shift();

            if (rating === 'again') {
                repeatedIds.add(currentCard.id);
                queue.push(currentCard);
            } else {
                completedCount += 1;
            }

            isFlipped = false;
            hasFlippedCurrentCard = false;

            if (queue.length === 0) {
                showSummary();
                return;
            }

            renderCurrentCard();
        };

        const restartSession = () => {
            queue = [...cards];
            completedCount = 0;
            isFlipped = false;
            hasFlippedCurrentCard = false;
            sessionFinished = false;
            startedAt = new Date();
            repeatedIds = new Set();
            stats = { again: 0, hard: 0, good: 0, easy: 0 };
            renderCurrentCard();
        };

        flashcardEl.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                return;
            }
            flipCard();
        });

        ratingFormEl.addEventListener('submit', (event) => {
            event.preventDefault();
            const submitter = event.submitter;
            if (!submitter) {
                return;
            }
            const rating = submitter.dataset.rating || submitter.value;
            rateCurrentCard(rating);
        });

        if (restartBtn) {
            restartBtn.addEventListener('click', restartSession);
        }

        document.addEventListener('keydown', (event) => {
            if (studyArea && studyArea.dataset.studyMode !== 'flashcards') {
                return;
            }

            if (sessionFinished || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            if (event.target.closest('input, textarea, select')) {
                return;
            }

            if (event.code === 'Space' || event.key === ' ') {
                const interactiveTarget = event.target.closest('button, a');
                if (interactiveTarget && interactiveTarget !== flipBtn) {
                    return;
                }
                event.preventDefault();
                flipCard();
                return;
            }

            if (Object.prototype.hasOwnProperty.call(RATING_BY_KEY, event.key)) {
                rateCurrentCard(RATING_BY_KEY[event.key]);
            }
        });

        restartSession();
    }

    initModeSwitcher();
    initFlashcardStudy();
})();
