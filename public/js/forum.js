(() => {
    'use strict';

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
