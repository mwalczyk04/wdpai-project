(() => {
    'use strict';

    const t = (key, params) => (window.VocabI18n ? window.VocabI18n.t(key, params) : key);
    const TITLE_MAX_LENGTH = 150;
    const CARD_TEXT_MAX_LENGTH = 200;
    const CARD_EXAMPLE_MAX_LENGTH = 1000;

    function setFieldState(input, errorMessage, markValidWhenEmpty = true) {
        if (!input) {
            return;
        }

        const errorElement = document.getElementById(input.id + '-error');

        if (errorMessage !== '') {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            input.setAttribute('aria-invalid', 'true');
            if (errorElement) {
                errorElement.textContent = errorMessage;
            }
            return;
        }

        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
        if (errorElement) {
            errorElement.textContent = '';
        }

        if (markValidWhenEmpty || input.value.trim() !== '') {
            input.classList.add('is-valid');
        } else {
            input.classList.remove('is-valid');
        }
    }

    function clearFieldState(input) {
        if (!input) {
            return;
        }

        input.classList.remove('is-invalid', 'is-valid');
        input.removeAttribute('aria-invalid');
        const errorElement = document.getElementById(input.id + '-error');
        if (errorElement) {
            errorElement.textContent = '';
        }
    }

    function buildFormField(labelText, inputId, inputName, fieldKey, placeholder, maxLength) {
        const wrapper = document.createElement('div');
        wrapper.className = 'form-field';

        const label = document.createElement('label');
        label.htmlFor = inputId;
        label.className = 'field-label';
        label.textContent = labelText;

        const input = document.createElement('input');
        input.type = 'text';
        input.id = inputId;
        input.name = inputName;
        input.className = 'field-input';
        input.maxLength = maxLength;
        input.placeholder = placeholder;
        input.dataset.cardField = fieldKey;
        input.setAttribute('aria-describedby', inputId + '-error');

        const error = document.createElement('p');
        error.id = inputId + '-error';
        error.className = 'field-error';
        error.setAttribute('aria-live', 'polite');

        wrapper.appendChild(label);
        wrapper.appendChild(input);
        wrapper.appendChild(error);

        return wrapper;
    }

    function createCardRow(index, displayNumber) {
        const row = document.createElement('div');
        row.className = 'card-row';
        row.dataset.cardRow = '';

        const header = document.createElement('div');
        header.className = 'card-row-header';

        const title = document.createElement('span');
        title.className = 'card-row-title';
        title.textContent = t('js.deck_form.card_title', { number: displayNumber });

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn-remove-card';
        removeBtn.textContent = t('js.deck_form.remove');

        header.appendChild(title);
        header.appendChild(removeBtn);

        const twoCols = document.createElement('div');
        twoCols.className = 'grid-two-cols';
        twoCols.appendChild(
            buildFormField(
                t('js.deck_form.front_label'),
                'card-front-' + index,
                'cards[' + index + '][front]',
                'front',
                t('js.deck_form.front_placeholder'),
                CARD_TEXT_MAX_LENGTH,
            ),
        );
        twoCols.appendChild(
            buildFormField(
                t('js.deck_form.back_label'),
                'card-back-' + index,
                'cards[' + index + '][back]',
                'back',
                t('js.deck_form.back_placeholder'),
                CARD_TEXT_MAX_LENGTH,
            ),
        );

        const exampleField = buildFormField(
            t('js.deck_form.example_label'),
            'card-example-' + index,
            'cards[' + index + '][example]',
            'example',
            t('js.deck_form.example_placeholder'),
            CARD_EXAMPLE_MAX_LENGTH,
        );

        row.appendChild(header);
        row.appendChild(twoCols);
        row.appendChild(exampleField);

        return row;
    }

    function initConfirmForms() {
        const confirmForms = document.querySelectorAll('form[data-confirm]');
        for (const form of confirmForms) {
            form.addEventListener('submit', (event) => {
                const message = form.dataset.confirm || t('js.deck_form.confirm_default');
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        }
    }

    function initDeckForm() {
        const form = document.getElementById('deck-form');
        const titleInput = document.getElementById('deck-title');
        const cardsContainer = document.getElementById('cards-container');
        const addCardBtn = document.getElementById('add-card-btn');
        const cardsCountEl = document.getElementById('cards-count');

        if (!form || !titleInput || !cardsContainer) {
            return;
        }

        form.noValidate = true;

        const touchedFields = new WeakSet();
        let nextIndex = Number.parseInt(cardsContainer.dataset.nextIndex || '0', 10);
        if (Number.isNaN(nextIndex) || nextIndex < 0) {
            nextIndex = cardsContainer.querySelectorAll('[data-card-row]').length;
        }

        const getCardInputs = (row) => ({
            front: row.querySelector('[data-card-field="front"]'),
            back: row.querySelector('[data-card-field="back"]'),
            example: row.querySelector('[data-card-field="example"]'),
            deleteCheckbox: row.querySelector('.card-delete-checkbox'),
        });

        const validateTitle = (forceShowError) => {
            const trimmed = titleInput.value.trim();
            let error = '';

            if (trimmed === '') {
                error = t('js.deck_form.title_required');
            } else if (trimmed.length > TITLE_MAX_LENGTH) {
                error = t('js.deck_form.title_max');
            }

            if (error === '' || forceShowError || touchedFields.has(titleInput) || titleInput.classList.contains('is-invalid')) {
                setFieldState(titleInput, error, true);
            }

            return error === '';
        };

        const validateCardRow = (row, forceShowAll) => {
            const { front, back, example, deleteCheckbox } = getCardInputs(row);
            if (!front || !back || !example) {
                return null;
            }

            if (deleteCheckbox && deleteCheckbox.checked) {
                clearFieldState(front);
                clearFieldState(back);
                clearFieldState(example);
                return null;
            }

            const isExisting = row.dataset.existingCard === '1';
            const frontVal = front.value.trim();
            const backVal = back.value.trim();
            const exampleVal = example.value.trim();
            const isCompletelyBlank = frontVal === '' && backVal === '' && exampleVal === '';

            if (isCompletelyBlank && !isExisting) {
                clearFieldState(front);
                clearFieldState(back);
                clearFieldState(example);
                return null;
            }

            let firstInvalid = null;

            let frontError = '';
            if (frontVal === '') {
                frontError = t('js.deck_form.front_required');
            } else if (frontVal.length > CARD_TEXT_MAX_LENGTH) {
                frontError = t('js.deck_form.front_max');
            }

            if (frontError === '' || forceShowAll || touchedFields.has(front) || front.classList.contains('is-invalid')) {
                setFieldState(front, frontError, true);
            }
            if (frontError !== '' && firstInvalid === null) {
                firstInvalid = front;
            }

            let backError = '';
            if (backVal === '') {
                backError = t('js.deck_form.back_required');
            } else if (backVal.length > CARD_TEXT_MAX_LENGTH) {
                backError = t('js.deck_form.back_max');
            }

            if (backError === '' || forceShowAll || touchedFields.has(back) || back.classList.contains('is-invalid')) {
                setFieldState(back, backError, true);
            }
            if (backError !== '' && firstInvalid === null) {
                firstInvalid = back;
            }

            let exampleError = '';
            if (exampleVal.length > CARD_EXAMPLE_MAX_LENGTH) {
                exampleError = t('js.deck_form.example_max');
            }
            setFieldState(example, exampleError, false);
            if (exampleError !== '' && firstInvalid === null) {
                firstInvalid = example;
            }

            return firstInvalid;
        };

        const renumberCards = () => {
            const rows = cardsContainer.querySelectorAll('[data-card-row]');
            let number = 1;
            for (const row of rows) {
                const titleEl = row.querySelector('.card-row-title');
                if (titleEl) {
                    titleEl.textContent = t('js.deck_form.card_title', { number });
                }
                number += 1;
            }
        };

        const updateCardsCount = () => {
            if (!cardsCountEl) {
                return;
            }

            const rows = cardsContainer.querySelectorAll('[data-card-row]');
            let count = 0;

            for (const row of rows) {
                const { front, back, deleteCheckbox } = getCardInputs(row);
                if (deleteCheckbox && deleteCheckbox.checked) {
                    continue;
                }
                const isExisting = row.dataset.existingCard === '1';
                const hasContent = (front && front.value.trim() !== '') || (back && back.value.trim() !== '');
                if (isExisting || hasContent) {
                    count += 1;
                }
            }

            cardsCountEl.textContent = String(count);
        };

        titleInput.addEventListener('blur', () => {
            touchedFields.add(titleInput);
            validateTitle(true);
        });

        titleInput.addEventListener('input', () => {
            validateTitle(false);
        });

        if (addCardBtn) {
            addCardBtn.addEventListener('click', () => {
                const currentCount = cardsContainer.querySelectorAll('[data-card-row]').length;
                const newRow = createCardRow(nextIndex, currentCount + 1);
                nextIndex += 1;
                cardsContainer.dataset.nextIndex = String(nextIndex);
                cardsContainer.appendChild(newRow);
                renumberCards();
                updateCardsCount();

                const firstInput = newRow.querySelector('[data-card-field="front"]');
                if (firstInput) {
                    firstInput.focus();
                }
            });
        }

        cardsContainer.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('.btn-remove-card');
            if (!removeBtn) {
                return;
            }

            const row = removeBtn.closest('[data-card-row]');
            if (row) {
                row.remove();
                renumberCards();
                updateCardsCount();
            }
        });

        cardsContainer.addEventListener('change', (event) => {
            const checkbox = event.target.closest('.card-delete-checkbox');
            if (!checkbox) {
                return;
            }

            const row = checkbox.closest('[data-card-row]');
            if (!row) {
                return;
            }

            row.classList.toggle('card-row-marked-delete', checkbox.checked);
            validateCardRow(row, false);
            updateCardsCount();
        });

        cardsContainer.addEventListener('focusout', (event) => {
            const field = event.target.closest('[data-card-field]');
            if (!field) {
                return;
            }

            touchedFields.add(field);
            const row = field.closest('[data-card-row]');
            if (row) {
                validateCardRow(row, false);
            }
        });

        cardsContainer.addEventListener('input', (event) => {
            const field = event.target.closest('[data-card-field]');
            if (!field) {
                return;
            }

            const row = field.closest('[data-card-row]');
            if (row) {
                validateCardRow(row, false);
                updateCardsCount();
            }
        });

        form.addEventListener('submit', (event) => {
            let firstInvalidInput = null;

            touchedFields.add(titleInput);
            if (!validateTitle(true)) {
                firstInvalidInput = titleInput;
            }

            const rows = cardsContainer.querySelectorAll('[data-card-row]');
            for (const row of rows) {
                const { front, back, example } = getCardInputs(row);
                if (front) {
                    touchedFields.add(front);
                }
                if (back) {
                    touchedFields.add(back);
                }
                if (example) {
                    touchedFields.add(example);
                }

                const invalidInRow = validateCardRow(row, true);
                if (invalidInRow !== null && firstInvalidInput === null) {
                    firstInvalidInput = invalidInRow;
                }
            }

            if (firstInvalidInput !== null) {
                event.preventDefault();
                firstInvalidInput.focus();
            }
        });

        updateCardsCount();
    }

    const COVER_MAX_BYTES = 2 * 1024 * 1024;
    const COVER_ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function initCoverUpload() {
        const input = document.getElementById('deck-cover');
        const dropzone = document.getElementById('cover-dropzone');
        const chooseBtn = document.getElementById('choose-cover-btn');
        const clearBtn = document.getElementById('clear-cover-btn');
        const preview = document.getElementById('cover-preview');
        const previewImg = document.getElementById('cover-preview-img');
        const fileNameEl = document.getElementById('cover-file-name');
        const errorEl = document.getElementById('deck-cover-error');
        const removeCheckbox = document.getElementById('remove-cover-checkbox');

        if (!input || !dropzone || !preview || !previewImg) {
            return;
        }

        const existingSrc = preview.dataset.existingSrc || '';
        let objectUrl = null;

        const revokeObjectUrl = () => {
            if (objectUrl !== null) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        };

        const setCoverError = (message) => {
            if (errorEl) {
                errorEl.textContent = message;
            }
            input.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
            dropzone.classList.toggle('is-invalid', message !== '');
        };

        const syncExistingPreview = () => {
            revokeObjectUrl();
            if (clearBtn) {
                clearBtn.classList.add('is-hidden');
            }

            if (existingSrc !== '' && !(removeCheckbox && removeCheckbox.checked)) {
                previewImg.src = existingSrc;
                preview.classList.remove('is-hidden');
                if (fileNameEl) {
                    fileNameEl.textContent = t('js.deck_form.cover_current');
                }
            } else {
                previewImg.removeAttribute('src');
                preview.classList.add('is-hidden');
                if (fileNameEl) {
                    fileNameEl.textContent = '';
                }
            }
        };

        const applySelectedFile = (file) => {
            if (!file) {
                syncExistingPreview();
                setCoverError('');
                return;
            }

            if (!COVER_ALLOWED_TYPES.includes(file.type)) {
                input.value = '';
                syncExistingPreview();
                setCoverError(t('js.deck_form.cover_format_error'));
                return;
            }

            if (file.size <= 0 || file.size > COVER_MAX_BYTES) {
                input.value = '';
                syncExistingPreview();
                setCoverError(t('js.deck_form.cover_size_error'));
                return;
            }

            setCoverError('');
            revokeObjectUrl();
            objectUrl = URL.createObjectURL(file);
            previewImg.src = objectUrl;
            preview.classList.remove('is-hidden');
            if (fileNameEl) {
                fileNameEl.textContent = file.name;
            }
            if (clearBtn) {
                clearBtn.classList.remove('is-hidden');
            }
            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }
        };

        if (chooseBtn) {
            chooseBtn.addEventListener('click', () => input.click());
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                setCoverError('');
                syncExistingPreview();
            });
        }

        input.addEventListener('change', () => {
            applySelectedFile(input.files && input.files[0] ? input.files[0] : null);
        });

        if (removeCheckbox) {
            removeCheckbox.addEventListener('change', () => {
                if (removeCheckbox.checked) {
                    input.value = '';
                    setCoverError('');
                }
                syncExistingPreview();
            });
        }

        const preventDragDefaults = (event) => {
            event.preventDefault();
            event.stopPropagation();
        };

        for (const eventName of ['dragenter', 'dragover']) {
            dropzone.addEventListener(eventName, (event) => {
                preventDragDefaults(event);
                dropzone.classList.add('is-dragover');
            });
        }

        for (const eventName of ['dragleave', 'drop']) {
            dropzone.addEventListener(eventName, (event) => {
                preventDragDefaults(event);
                dropzone.classList.remove('is-dragover');
            });
        }

        dropzone.addEventListener('drop', (event) => {
            const files = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files : null;
            if (!files || files.length === 0) {
                return;
            }

            if (typeof DataTransfer !== 'undefined') {
                const transfer = new DataTransfer();
                transfer.items.add(files[0]);
                input.files = transfer.files;
            }
            applySelectedFile(files[0]);
        });

        window.addEventListener('beforeunload', revokeObjectUrl);
        syncExistingPreview();
    }

    initConfirmForms();
    initCoverUpload();
    initDeckForm();
})();
