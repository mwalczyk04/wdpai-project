(() => {
    'use strict';

    const showVoteStatus = (message, isError = false) => {
        const statusEl = document.getElementById('forum-vote-status');
        if (!statusEl) {
            return;
        }

        statusEl.textContent = message;
        statusEl.classList.toggle('is-error', isError);
        statusEl.hidden = message === '';
    };

    const readApiError = async (response) => {
        try {
            const payload = await response.json();
            return payload.error || ('Błąd HTTP ' + response.status + '.');
        } catch {
            return 'Błąd HTTP ' + response.status + '.';
        }
    };

    const handleVoteClick = async (button) => {
        const endpoint = button.dataset.voteEndpoint || '';
        const threadContainer = document.querySelector('[data-forum-thread]');
        const csrfToken = threadContainer?.dataset.voteCsrfToken || '';

        if (endpoint === '') {
            return;
        }

        if (csrfToken === '') {
            showVoteStatus('Zaloguj się, aby głosować na forum.', true);
            return;
        }

        button.disabled = true;
        showVoteStatus('');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
            });

            if (!response.ok) {
                throw new Error(await readApiError(response));
            }

            const payload = await response.json();
            const data = payload.data || {};
            const votesCount = Number(data.votesCount ?? 0);
            const voted = Boolean(data.voted);
            const targetLabel = button.dataset.voteLabel || 'wpis';

            button.textContent = '▲ ' + String(votesCount);
            button.classList.toggle('is-voted', voted);
            button.setAttribute('aria-pressed', String(voted));
            button.setAttribute('aria-label', 'Zagłosuj na ' + targetLabel + ' (głosów: ' + String(votesCount) + ')');
        } catch (error) {
            showVoteStatus(error.message || 'Nie udało się zapisać głosu.', true);
        } finally {
            button.disabled = false;
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) {
            return;
        }

        const message = form.dataset.confirm || 'Czy na pewno chcesz wykonać tę operację?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', (event) => {
        const voteBtn = event.target.closest('button[data-vote-endpoint]');
        if (voteBtn) {
            handleVoteClick(voteBtn);
            return;
        }

        const toggleBtn = event.target.closest('[data-reply-edit-toggle]');
        if (toggleBtn) {
            const replyId = toggleBtn.dataset.replyEditToggle || '';
            const bodyEl = document.getElementById('reply-body-' + replyId);
            const editForm = document.getElementById('reply-edit-form-' + replyId);
            if (!bodyEl || !editForm) {
                return;
            }

            const opening = editForm.hidden;
            editForm.hidden = !opening;
            bodyEl.hidden = opening;

            if (opening) {
                const textarea = editForm.querySelector('textarea');
                if (textarea) {
                    textarea.focus();
                }
            }
            return;
        }

        const cancelBtn = event.target.closest('[data-reply-edit-cancel]');
        if (cancelBtn) {
            const replyId = cancelBtn.dataset.replyEditCancel || '';
            const bodyEl = document.getElementById('reply-body-' + replyId);
            const editForm = document.getElementById('reply-edit-form-' + replyId);
            if (bodyEl && editForm) {
                editForm.hidden = true;
                bodyEl.hidden = false;
            }
            return;
        }

        const mentionBtn = event.target.closest('[data-reply-mention]');
        if (mentionBtn) {
            const authorName = (mentionBtn.dataset.replyMention || '').trim();
            const replyInput = document.getElementById('reply-body');
            if (!replyInput || authorName === '') {
                return;
            }

            const prefix = '@' + authorName + ' ';
            if (!replyInput.value.startsWith(prefix)) {
                replyInput.value = prefix + replyInput.value.trimStart();
            }

            replyInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            replyInput.focus();
        }
    });
})();
