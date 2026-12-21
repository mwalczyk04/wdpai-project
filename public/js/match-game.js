(() => {
    'use strict';

    const t = (key, params) => (window.VocabI18n ? window.VocabI18n.t(key, params) : key);
    const WAVE_SIZE = 6;
    const TIMED_DURATION_SECONDS = 120;
    const WRONG_FEEDBACK_MS = 450;
    const NEXT_WAVE_DELAY_MS = 350;

    function parseCardsData() {
        const dataEl = document.getElementById('deck-cards-data');
        if (!dataEl) {
            return [];
        }

        try {
            const parsed = JSON.parse(dataEl.textContent || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            console.error('Błąd odczytu danych fiszek do minigry:', error);
            return [];
        }
    }

    function shuffle(items) {
        const copy = [...items];
        for (let i = copy.length - 1; i > 0; i -= 1) {
            const j = Math.floor(Math.random() * (i + 1));
            const temp = copy[i];
            copy[i] = copy[j];
            copy[j] = temp;
        }
        return copy;
    }

    function chunkCards(list, size) {
        const chunks = [];
        for (let i = 0; i < list.length; i += size) {
            chunks.push(list.slice(i, i + size));
        }
        return chunks;
    }

    function formatTime(totalSeconds) {
        const clamped = Math.max(0, totalSeconds);
        const minutes = String(Math.floor(clamped / 60)).padStart(2, '0');
        const seconds = String(clamped % 60).padStart(2, '0');
        return minutes + ':' + seconds;
    }

    function normalizeText(value) {
        return String(value || '').trim().toLowerCase();
    }

    function initMatchGame() {
        const cards = parseCardsData();
        if (cards.length < 2) {
            return;
        }

        const studyArea = document.getElementById('study-area');
        const startScreen = document.getElementById('match-start-screen');
        const playScreen = document.getElementById('match-play-screen');
        const resultScreen = document.getElementById('match-result-screen');
        const startBtn = document.getElementById('match-start-btn');
        const resetBtn = document.getElementById('match-reset-btn');
        const replayBtn = document.getElementById('match-replay-btn');
        const changeModeBtn = document.getElementById('match-change-mode-btn');
        const timerEl = document.getElementById('match-timer');
        const timerValueEl = document.getElementById('match-timer-value');
        const pairsValueEl = document.getElementById('match-pairs-value');
        const waveBadgeEl = document.getElementById('match-wave-badge');
        const mistakesValueEl = document.getElementById('match-mistakes-value');
        const accuracyValueEl = document.getElementById('match-accuracy-value');
        const progressBarEl = document.getElementById('match-progress-bar');
        const liveStatusEl = document.getElementById('match-live-status');
        const termsColEl = document.getElementById('match-terms-col');
        const defsColEl = document.getElementById('match-defs-col');
        const resultTitleEl = document.getElementById('match-result-title');
        const resultSubtitleEl = document.getElementById('match-result-subtitle');
        const statTimeEl = document.getElementById('match-stat-time');
        const statPairsEl = document.getElementById('match-stat-pairs');
        const statMistakesEl = document.getElementById('match-stat-mistakes');
        const statAccuracyEl = document.getElementById('match-stat-accuracy');
        const perfectBadgeEl = document.getElementById('match-perfect-badge');
        const mistakesBoxEl = document.getElementById('match-mistakes-box');
        const mistakesListEl = document.getElementById('match-mistakes-list');

        if (
            !studyArea || !startScreen || !playScreen || !resultScreen || !startBtn ||
            !termsColEl || !defsColEl || !timerEl || !timerValueEl
        ) {
            return;
        }

        let timeMode = 'timed';
        let waves = [];
        let currentWaveIndex = 0;
        let matchedInWave = 0;
        let totalMatched = 0;
        let mistakesCount = 0;
        let mistakeCardsById = new Map();
        let elapsedSeconds = 0;
        let remainingSeconds = TIMED_DURATION_SECONDS;
        let isRunning = false;
        let isLocked = false;
        let selectedTermBtn = null;
        let selectedDefBtn = null;
        let timerId = null;
        const pendingTimeouts = new Set();

        const scheduleTimeout = (callback, delay) => {
            const id = window.setTimeout(() => {
                pendingTimeouts.delete(id);
                callback();
            }, delay);
            pendingTimeouts.add(id);
            return id;
        };

        const clearAllTimers = () => {
            if (timerId !== null) {
                window.clearInterval(timerId);
                timerId = null;
            }
            for (const id of pendingTimeouts) {
                window.clearTimeout(id);
            }
            pendingTimeouts.clear();
        };

        const announce = (message) => {
            if (liveStatusEl) {
                liveStatusEl.textContent = message;
            }
        };

        const getSelectedTimeMode = () => {
            const checked = startScreen.querySelector('input[name="match_time_mode"]:checked');
            return checked && checked.value === 'untimed' ? 'untimed' : 'timed';
        };

        const showScreen = (screenName) => {
            startScreen.hidden = screenName !== 'start';
            playScreen.hidden = screenName !== 'play';
            resultScreen.hidden = screenName !== 'result';
        };

        const updateTimerDisplay = () => {
            const shownSeconds = timeMode === 'timed' ? remainingSeconds : elapsedSeconds;
            timerValueEl.textContent = formatTime(shownSeconds);

            const isWarning = timeMode === 'timed' && remainingSeconds <= 20 && remainingSeconds > 10;
            const isDanger = timeMode === 'timed' && remainingSeconds <= 10;
            timerEl.classList.toggle('is-warning', isWarning);
            timerEl.classList.toggle('is-danger', isDanger);
        };

        const updateHud = () => {
            if (pairsValueEl) {
                pairsValueEl.textContent = totalMatched + ' / ' + cards.length;
            }

            if (waveBadgeEl) {
                if (waves.length <= 1) {
                    waveBadgeEl.hidden = true;
                } else {
                    waveBadgeEl.hidden = false;
                    waveBadgeEl.textContent = t('js.match.wave', {
                        current: currentWaveIndex + 1,
                        total: waves.length,
                    });
                }
            }

            if (mistakesValueEl) {
                mistakesValueEl.textContent = String(mistakesCount);
            }

            const attempts = totalMatched + mistakesCount;
            const accuracy = attempts === 0 ? 100 : Math.round((totalMatched / attempts) * 100);
            if (accuracyValueEl) {
                accuracyValueEl.textContent = accuracy + '%';
            }

            if (progressBarEl) {
                const percent = Math.round((totalMatched / cards.length) * 100);
                progressBarEl.style.width = percent + '%';
                progressBarEl.setAttribute('aria-valuenow', String(totalMatched));
            }
        };

        const createTileButton = (card, side) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'match-tile';
            button.dataset.side = side;
            button.dataset.cardId = String(card.id);
            button.dataset.front = String(card.front || '');
            button.dataset.back = String(card.back || '');
            button.setAttribute('aria-pressed', 'false');
            button.textContent = side === 'term' ? String(card.front || '') : String(card.back || '');
            return button;
        };

        const renderCurrentWave = () => {
            const wave = waves[currentWaveIndex] || [];
            matchedInWave = 0;
            selectedTermBtn = null;
            selectedDefBtn = null;

            const termTiles = shuffle(wave).map((card) => createTileButton(card, 'term'));
            const defTiles = shuffle(wave).map((card) => createTileButton(card, 'def'));

            termsColEl.replaceChildren(...termTiles);
            defsColEl.replaceChildren(...defTiles);
            updateHud();
        };

        const resetToStart = () => {
            clearAllTimers();
            isRunning = false;
            isLocked = false;
            selectedTermBtn = null;
            selectedDefBtn = null;
            timerEl.classList.remove('is-warning', 'is-danger');
            showScreen('start');
            announce('');
        };

        const finishGame = (won) => {
            clearAllTimers();
            isRunning = false;
            isLocked = false;

            const attempts = totalMatched + mistakesCount;
            const accuracy = attempts === 0 ? 0 : Math.round((totalMatched / attempts) * 100);

            if (resultTitleEl) {
                resultTitleEl.textContent = won ? t('js.match.win_title') : t('js.match.lose_title');
            }
            if (resultSubtitleEl) {
                resultSubtitleEl.textContent = timeMode === 'timed'
                    ? t('js.match.mode_timed')
                    : t('js.match.mode_untimed');
            }
            if (statTimeEl) {
                statTimeEl.textContent = formatTime(elapsedSeconds);
            }
            if (statPairsEl) {
                statPairsEl.textContent = totalMatched + ' / ' + cards.length;
            }
            if (statMistakesEl) {
                statMistakesEl.textContent = String(mistakesCount);
            }
            if (statAccuracyEl) {
                statAccuracyEl.textContent = accuracy + '%';
            }
            if (perfectBadgeEl) {
                perfectBadgeEl.hidden = !(won && mistakesCount === 0);
            }

            if (mistakesBoxEl && mistakesListEl) {
                mistakesListEl.replaceChildren();
                if (mistakeCardsById.size === 0) {
                    mistakesBoxEl.hidden = true;
                } else {
                    const items = [];
                    for (const card of mistakeCardsById.values()) {
                        const li = document.createElement('li');
                        li.className = 'match-mistake-item';

                        const termSpan = document.createElement('span');
                        termSpan.className = 'match-mistake-term';
                        termSpan.textContent = String(card.front || '');

                        const backSpan = document.createElement('span');
                        backSpan.className = 'match-mistake-back';
                        backSpan.textContent = String(card.back || '');

                        li.append(termSpan, backSpan);
                        items.push(li);
                    }
                    mistakesListEl.replaceChildren(...items);
                    mistakesBoxEl.hidden = false;
                }
            }

            showScreen('result');
            announce(won ? t('js.match.win_announce') : t('js.match.lose_announce'));
        };

        const startGame = (mode) => {
            clearAllTimers();
            timeMode = mode === 'untimed' ? 'untimed' : 'timed';
            waves = chunkCards(shuffle(cards), WAVE_SIZE);
            currentWaveIndex = 0;
            matchedInWave = 0;
            totalMatched = 0;
            mistakesCount = 0;
            mistakeCardsById = new Map();
            elapsedSeconds = 0;
            remainingSeconds = TIMED_DURATION_SECONDS;
            isRunning = true;
            isLocked = false;
            selectedTermBtn = null;
            selectedDefBtn = null;

            showScreen('play');
            renderCurrentWave();
            updateTimerDisplay();
            announce(t('js.match.start_announce'));

            timerId = window.setInterval(() => {
                elapsedSeconds += 1;

                if (timeMode === 'timed') {
                    remainingSeconds = Math.max(0, remainingSeconds - 1);
                    updateTimerDisplay();
                    if (remainingSeconds <= 0) {
                        finishGame(false);
                    }
                    return;
                }

                updateTimerDisplay();
            }, 1000);
        };

        const clearSelection = () => {
            if (selectedTermBtn) {
                selectedTermBtn.classList.remove('is-selected');
                selectedTermBtn.setAttribute('aria-pressed', 'false');
                selectedTermBtn = null;
            }
            if (selectedDefBtn) {
                selectedDefBtn.classList.remove('is-selected');
                selectedDefBtn.setAttribute('aria-pressed', 'false');
                selectedDefBtn = null;
            }
        };

        const isValidPair = (termBtn, defBtn) => {
            if (Number(termBtn.dataset.cardId) === Number(defBtn.dataset.cardId)) {
                return true;
            }

            const wave = waves[currentWaveIndex] || [];
            const termText = normalizeText(termBtn.dataset.front);
            const defText = normalizeText(defBtn.dataset.back);

            return wave.some(
                (card) => normalizeText(card.front) === termText && normalizeText(card.back) === defText,
            );
        };

        const handlePairAttempt = () => {
            if (!selectedTermBtn || !selectedDefBtn) {
                return;
            }

            const termBtn = selectedTermBtn;
            const defBtn = selectedDefBtn;

            if (isValidPair(termBtn, defBtn)) {
                termBtn.classList.remove('is-selected');
                defBtn.classList.remove('is-selected');
                termBtn.classList.add('is-matched');
                defBtn.classList.add('is-matched');
                termBtn.disabled = true;
                defBtn.disabled = true;
                termBtn.setAttribute('aria-pressed', 'false');
                defBtn.setAttribute('aria-pressed', 'false');

                selectedTermBtn = null;
                selectedDefBtn = null;
                matchedInWave += 1;
                totalMatched += 1;
                updateHud();
                announce(t('js.match.correct_announce'));

                const currentWave = waves[currentWaveIndex] || [];
                if (matchedInWave >= currentWave.length) {
                    if (currentWaveIndex + 1 < waves.length) {
                        isLocked = true;
                        scheduleTimeout(() => {
                            if (!isRunning) {
                                return;
                            }
                            currentWaveIndex += 1;
                            renderCurrentWave();
                            isLocked = false;
                            announce(t('js.match.next_wave_announce'));
                        }, NEXT_WAVE_DELAY_MS);
                    } else {
                        finishGame(true);
                    }
                }
                return;
            }

            mistakesCount += 1;
            const termCardId = Number(termBtn.dataset.cardId);
            const termCard = cards.find((card) => Number(card.id) === termCardId);
            if (termCard && !mistakeCardsById.has(termCardId)) {
                mistakeCardsById.set(termCardId, termCard);
            }

            updateHud();
            isLocked = true;
            termBtn.classList.remove('is-selected');
            defBtn.classList.remove('is-selected');
            termBtn.classList.add('is-wrong');
            defBtn.classList.add('is-wrong');
            termBtn.setAttribute('aria-pressed', 'false');
            defBtn.setAttribute('aria-pressed', 'false');
            announce(t('js.match.wrong_announce'));

            scheduleTimeout(() => {
                termBtn.classList.remove('is-wrong');
                defBtn.classList.remove('is-wrong');
                selectedTermBtn = null;
                selectedDefBtn = null;
                isLocked = false;
            }, WRONG_FEEDBACK_MS);
        };

        const handleTileClick = (event) => {
            if (!isRunning || isLocked) {
                return;
            }

            const tile = event.target.closest('.match-tile');
            if (!tile || tile.disabled) {
                return;
            }

            const side = tile.dataset.side;
            if (side === 'term') {
                if (selectedTermBtn === tile) {
                    tile.classList.remove('is-selected');
                    tile.setAttribute('aria-pressed', 'false');
                    selectedTermBtn = null;
                    return;
                }
                if (selectedTermBtn) {
                    selectedTermBtn.classList.remove('is-selected');
                    selectedTermBtn.setAttribute('aria-pressed', 'false');
                }
                selectedTermBtn = tile;
                tile.classList.add('is-selected');
                tile.setAttribute('aria-pressed', 'true');
            } else if (side === 'def') {
                if (selectedDefBtn === tile) {
                    tile.classList.remove('is-selected');
                    tile.setAttribute('aria-pressed', 'false');
                    selectedDefBtn = null;
                    return;
                }
                if (selectedDefBtn) {
                    selectedDefBtn.classList.remove('is-selected');
                    selectedDefBtn.setAttribute('aria-pressed', 'false');
                }
                selectedDefBtn = tile;
                tile.classList.add('is-selected');
                tile.setAttribute('aria-pressed', 'true');
            }

            if (selectedTermBtn && selectedDefBtn) {
                handlePairAttempt();
            }
        };

        termsColEl.addEventListener('click', handleTileClick);
        defsColEl.addEventListener('click', handleTileClick);

        startBtn.addEventListener('click', () => {
            startGame(getSelectedTimeMode());
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', resetToStart);
        }
        if (replayBtn) {
            replayBtn.addEventListener('click', () => {
                startGame(timeMode);
            });
        }
        if (changeModeBtn) {
            changeModeBtn.addEventListener('click', resetToStart);
        }

        studyArea.addEventListener('study:modechange', (event) => {
            if (event.detail?.mode !== 'match') {
                resetToStart();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (
                event.key === 'Escape' &&
                isRunning &&
                !isLocked &&
                studyArea.dataset.studyMode === 'match'
            ) {
                clearSelection();
            }
        });
    }

    initMatchGame();
})();
