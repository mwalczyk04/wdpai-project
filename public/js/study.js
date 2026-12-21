(() => {
    'use strict';

    const t = (key, params) => (window.VocabI18n ? window.VocabI18n.t(key, params) : key);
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
        const caughtUpEl = document.getElementById('study-caught-up');
        const practiceAllBtn = document.getElementById('practice-all-btn');
        const syncStatusEl = document.getElementById('study-sync-status');
        const summaryMetaEl = document.getElementById('summary-meta');
        const reviewCsrfToken = studyArea?.dataset.reviewCsrfToken || '';
        const ratingButtons = ratingFormEl.querySelectorAll('.btn-rate');
        const statEls = {
            again: document.getElementById('stat-again'),
            hard: document.getElementById('stat-hard'),
            good: document.getElementById('stat-good'),
            easy: document.getElementById('stat-easy'),
        };

        let queue = [];
        let sessionTotal = 0;
        let completedCount = 0;
        let isFlipped = false;
        let hasFlippedCurrentCard = false;
        let sessionFinished = false;
        let inCaughtUpState = false;
        let isPracticeAll = false;
        let isSubmitting = false;
        let startedAt = new Date();
        let repeatedIds = new Set();
        let stats = { again: 0, hard: 0, good: 0, easy: 0 };

        const setSyncError = (message) => {
            if (!syncStatusEl) {
                return;
            }
            syncStatusEl.textContent = message;
            syncStatusEl.classList.toggle('is-error', message !== '');
            syncStatusEl.hidden = message === '';
        };

        const setRatingsEnabled = (enabled) => {
            for (const btn of ratingButtons) {
                btn.disabled = !enabled;
            }
        };

        const renderProgress = () => {
            if (!progressEl) {
                return;
            }

            if (inCaughtUpState) {
                progressEl.textContent = t('js.study.progress_caught_up', { total: cards.length });
                return;
            }

            if (sessionFinished) {
                progressEl.textContent = t('js.study.progress_done', { total: sessionTotal });
                return;
            }

            const currentIndex = Math.min(completedCount + 1, sessionTotal);
            const currentCard = queue[0];
            const isRepeat = currentCard && repeatedIds.has(currentCard.id);
            const suffix = isPracticeAll ? '' : t('js.study.due_suffix');
            progressEl.textContent = isRepeat
                ? t('js.study.progress_repeat', { current: currentIndex, total: sessionTotal, suffix })
                : t('js.study.progress_card', { current: currentIndex, total: sessionTotal, suffix });
        };

        const renderCurrentCard = () => {
            const card = queue[0];
            if (!card) {
                return;
            }

            inCaughtUpState = false;
            flashcardEl.hidden = false;
            ratingSectionEl.hidden = false;
            summaryEl.hidden = true;
            if (caughtUpEl) {
                caughtUpEl.hidden = true;
            }
            flashcardEl.classList.toggle('is-flipped', isFlipped);

            if (sideBadgeEl) {
                const sideText = isFlipped ? t('js.study.side_back') : t('js.study.side_front');
                sideBadgeEl.textContent = repeatedIds.has(card.id)
                    ? sideText + ' · ' + t('js.study.repeat_badge')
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

            setRatingsEnabled(hasFlippedCurrentCard && !isSubmitting);
            renderProgress();
        };

        const showCaughtUp = () => {
            inCaughtUpState = true;
            sessionFinished = false;
            flashcardEl.hidden = true;
            ratingSectionEl.hidden = true;
            summaryEl.hidden = true;
            if (caughtUpEl) {
                caughtUpEl.hidden = false;
            }
            setSyncError('');
            setRatingsEnabled(false);
            renderProgress();
        };

        const showSummary = () => {
            sessionFinished = true;
            inCaughtUpState = false;
            flashcardEl.hidden = true;
            ratingSectionEl.hidden = true;
            summaryEl.hidden = false;
            if (caughtUpEl) {
                caughtUpEl.hidden = true;
            }
            setSyncError('');
            setRatingsEnabled(false);
            renderProgress();

            if (summaryMetaEl) {
                summaryMetaEl.textContent = t('js.study.summary_meta', {
                    count: sessionTotal,
                    duration: formatDuration(startedAt),
                });
            }

            for (const key of Object.keys(statEls)) {
                if (statEls[key]) {
                    statEls[key].textContent = String(stats[key]);
                }
            }
        };

        const flipCard = () => {
            if (inCaughtUpState || sessionFinished || isSubmitting || queue.length === 0) {
                return;
            }

            isFlipped = !isFlipped;
            hasFlippedCurrentCard = true;
            renderCurrentCard();
        };

        const rateCurrentCard = async (rating) => {
            if (inCaughtUpState || sessionFinished || isSubmitting || !hasFlippedCurrentCard || queue.length === 0) {
                return;
            }

            if (!Object.prototype.hasOwnProperty.call(stats, rating)) {
                return;
            }

            const currentCard = queue[0];
            isSubmitting = true;
            setRatingsEnabled(false);
            setSyncError('');

            try {
                const response = await fetch('/api/cards/' + String(currentCard.id) + '/review', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': reviewCsrfToken,
                    },
                    body: JSON.stringify({ rating }),
                });

                if (!response.ok) {
                    let errorMessage = t('js.study.save_error', { status: response.status });
                    try {
                        const errorPayload = await response.json();
                        if (errorPayload && errorPayload.error) {
                            errorMessage = errorPayload.error;
                        }
                    } catch {
                    }
                    throw new Error(errorMessage);
                }

                currentCard.due = rating === 'again';
                stats[rating] += 1;
                queue.shift();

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
            } catch (error) {
                setSyncError(error.message || t('js.study.connection_error'));
                setRatingsEnabled(true);
            } finally {
                isSubmitting = false;
            }
        };

        const startSession = (sessionCards, practiceAll) => {
            queue = [...sessionCards];
            sessionTotal = queue.length;
            isPracticeAll = Boolean(practiceAll);
            completedCount = 0;
            isFlipped = false;
            hasFlippedCurrentCard = false;
            sessionFinished = false;
            inCaughtUpState = false;
            startedAt = new Date();
            repeatedIds = new Set();
            stats = { again: 0, hard: 0, good: 0, easy: 0 };
            setSyncError('');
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

        if (practiceAllBtn) {
            practiceAllBtn.addEventListener('click', () => {
                startSession(cards, true);
            });
        }

        if (restartBtn) {
            restartBtn.addEventListener('click', () => {
                startSession(cards, true);
            });
        }

        document.addEventListener('keydown', (event) => {
            if (studyArea && studyArea.dataset.studyMode !== 'flashcards') {
                return;
            }

            if (inCaughtUpState || sessionFinished || isSubmitting || event.ctrlKey || event.metaKey || event.altKey) {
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

        const dueCards = cards.filter((card) => card.due !== false);
        if (dueCards.length === 0) {
            showCaughtUp();
        } else {
            startSession(dueCards, false);
        }
    }

    initModeSwitcher();
    initFlashcardStudy();
})();
