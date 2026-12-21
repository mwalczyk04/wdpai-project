(() => {
    'use strict';

    const t = (key, params) => (window.VocabI18n ? window.VocabI18n.t(key, params) : key);
    const panel = document.querySelector('[data-users-panel]');
    if (!panel) {
        return;
    }

    const endpoint = panel.dataset.endpoint || '/api/users';
    const csrfToken = panel.dataset.csrfToken || '';
    const currentUserId = Number.parseInt(panel.dataset.currentUserId || '0', 10);
    const list = panel.querySelector('[data-users-list]');
    const statusEl = panel.querySelector('[data-users-status]');
    const refreshButton = panel.querySelector('[data-users-refresh]');

    if (!list || !statusEl || !refreshButton) {
        return;
    }

    const setStatus = (message, isError = false) => {
        statusEl.textContent = message;
        statusEl.classList.toggle('is-error', isError);
    };

    const createIcon = (iconName) => {
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + iconName;
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    };

    const createActionButton = (action, label, iconName) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = action;
        button.className = 'user-action user-action--' + action;
        button.setAttribute('aria-label', label);
        button.title = label;
        button.appendChild(createIcon(iconName));
        return button;
    };

    const syncStatusBadge = (badgeEl, role, isBlocked) => {
        badgeEl.textContent = isBlocked ? t('js.users.blocked') : role;
        badgeEl.classList.toggle('is-blocked', isBlocked);
        badgeEl.classList.toggle('is-admin', !isBlocked && role === 'ADMIN');
    };

    const createUserRow = (user) => {
        const item = document.createElement('li');
        item.className = 'user-row';
        if (user.isBlocked) {
            item.classList.add('is-blocked');
        }
        item.dataset.userId = String(user.id);
        item.dataset.blocked = String(Boolean(user.isBlocked));
        item.dataset.userRole = String(user.role || 'USER');

        const identity = document.createElement('div');
        identity.className = 'user-row__identity';

        const nameRow = document.createElement('div');
        nameRow.className = 'user-row__name-row';

        const nameEl = document.createElement('strong');
        nameEl.className = 'user-row__name';
        nameEl.textContent = String(user.name || '');

        const badge = document.createElement('span');
        badge.className = 'user-row__status';
        badge.dataset.userStatus = '';
        syncStatusBadge(badge, item.dataset.userRole, Boolean(user.isBlocked));

        nameRow.append(nameEl, badge);

        const emailEl = document.createElement('span');
        emailEl.className = 'user-row__email';
        emailEl.textContent = String(user.email || '');

        identity.append(nameRow, emailEl);

        const actions = document.createElement('div');
        actions.className = 'user-row__actions';

        if (Number(user.id) === currentUserId) {
            const selfBadge = document.createElement('span');
            selfBadge.className = 'user-row__self-badge';
            selfBadge.textContent = t('js.users.self');
            actions.appendChild(selfBadge);
        } else {
            const blockLabel = user.isBlocked ? t('js.users.unblock') : t('js.users.block');
            const blockIcon = user.isBlocked ? 'fa-lock-open' : 'fa-lock';
            actions.append(
                createActionButton('block', blockLabel, blockIcon),
                createActionButton('delete', t('js.users.delete'), 'fa-trash'),
            );
        }

        item.append(identity, actions);
        return item;
    };

    const renderUsers = (users) => {
        list.replaceChildren(...users.map(createUserRow));
        setStatus(
            users.length === 0
                ? t('js.users.empty')
                : t('js.users.count', { count: users.length }),
        );
    };

    const readErrorMessage = async (response) => {
        try {
            const payload = await response.json();
            if (payload && typeof payload.error === 'string' && payload.error !== '') {
                return payload.error;
            }
        } catch (error) {
        }

        return t('js.http_error', { status: response.status });
    };

    const loadUsers = async () => {
        setStatus(t('js.users.loading'));
        refreshButton.disabled = true;

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(await readErrorMessage(response));
            }

            const payload = await response.json();
            const users = Array.isArray(payload.data) ? payload.data : [];
            renderUsers(users);
        } catch (error) {
            setStatus(error.message || t('js.users.load_error'), true);
        } finally {
            refreshButton.disabled = false;
        }
    };

    const toggleBlocked = async (row, button) => {
        const userId = row.dataset.userId;
        const nextBlocked = row.dataset.blocked !== 'true';

        button.disabled = true;
        setStatus(nextBlocked ? t('js.users.blocking') : t('js.users.unblocking'));

        try {
            const response = await fetch(endpoint + '/' + userId + '/block', {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ isBlocked: nextBlocked }),
            });

            if (!response.ok) {
                throw new Error(await readErrorMessage(response));
            }

            const payload = await response.json();
            const isBlocked = Boolean(payload.data && payload.data.isBlocked);

            row.dataset.blocked = String(isBlocked);
            row.classList.toggle('is-blocked', isBlocked);

            const statusBadge = row.querySelector('[data-user-status]');
            if (statusBadge) {
                syncStatusBadge(statusBadge, row.dataset.userRole || 'USER', isBlocked);
            }

            button.replaceChildren(createIcon(isBlocked ? 'fa-lock-open' : 'fa-lock'));
            const nextLabel = isBlocked ? t('js.users.unblock') : t('js.users.block');
            button.setAttribute('aria-label', nextLabel);
            button.title = nextLabel;

            setStatus(isBlocked ? t('js.users.blocked_done') : t('js.users.unblocked_done'));
        } catch (error) {
            setStatus(error.message || t('js.users.block_error'), true);
        } finally {
            button.disabled = false;
        }
    };

    const deleteUser = async (row, button) => {
        const userId = row.dataset.userId;
        if (!window.confirm(t('js.users.delete_confirm'))) {
            return;
        }

        button.disabled = true;
        setStatus(t('js.users.deleting'));

        try {
            const response = await fetch(endpoint + '/' + userId, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
            });

            if (!response.ok) {
                throw new Error(await readErrorMessage(response));
            }

            row.remove();
            const remaining = list.querySelectorAll('[data-user-id]').length;
            setStatus(
                remaining === 0
                    ? t('js.users.empty')
                    : t('js.users.deleted_count', { count: remaining }),
            );
        } catch (error) {
            button.disabled = false;
            setStatus(error.message || t('js.users.delete_error'), true);
        }
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        const row = button ? button.closest('[data-user-id]') : null;
        if (!button || !row) {
            return;
        }

        if (button.dataset.action === 'block') {
            toggleBlocked(row, button);
            return;
        }

        if (button.dataset.action === 'delete') {
            deleteUser(row, button);
        }
    });

    refreshButton.addEventListener('click', loadUsers);
    loadUsers();
})();
