(() => {
    'use strict';

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function isValidEmail(value) {
        const trimmed = value.trim();
        return trimmed !== '' && trimmed.length <= 255 && EMAIL_REGEX.test(trimmed);
    }

    function setFieldState(input, errorMessage) {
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
        input.classList.add('is-valid');
        input.removeAttribute('aria-invalid');
        if (errorElement) {
            errorElement.textContent = '';
        }
    }

    function attachFormValidation(form, fields) {
        if (!form || fields.length === 0) {
            return;
        }

        form.noValidate = true;
        const touchedFields = new WeakSet();
        const descriptorByInput = new Map();

        for (const descriptor of fields) {
            if (!descriptor.input) {
                continue;
            }
            descriptorByInput.set(descriptor.input, descriptor);
        }

        const runValidation = (descriptor, forceShowError) => {
            const error = descriptor.validate();
            const isTouched = touchedFields.has(descriptor.input);
            const isCurrentlyInvalid = descriptor.input.classList.contains('is-invalid');

            if (error === '' || forceShowError || isTouched || isCurrentlyInvalid) {
                setFieldState(descriptor.input, error);
            }

            return error === '';
        };

        for (const descriptor of descriptorByInput.values()) {
            const { input, onInputAlsoRevalidate = [] } = descriptor;

            input.addEventListener('blur', () => {
                touchedFields.add(input);
                runValidation(descriptor, true);
            });

            input.addEventListener('input', () => {
                runValidation(descriptor, false);

                for (const dependentInput of onInputAlsoRevalidate) {
                    const dependentDescriptor = descriptorByInput.get(dependentInput);
                    if (!dependentDescriptor) {
                        continue;
                    }
                    if (touchedFields.has(dependentInput) || dependentInput.value !== '') {
                        touchedFields.add(dependentInput);
                        runValidation(dependentDescriptor, true);
                    }
                }
            });
        }

        form.addEventListener('submit', (event) => {
            let firstInvalidInput = null;

            for (const descriptor of descriptorByInput.values()) {
                touchedFields.add(descriptor.input);
                const isValid = runValidation(descriptor, true);
                if (!isValid && firstInvalidInput === null) {
                    firstInvalidInput = descriptor.input;
                }
            }

            if (firstInvalidInput !== null) {
                event.preventDefault();
                firstInvalidInput.focus();
            }
        });
    }

    function initLoginValidation() {
        const loginForm = document.getElementById('login');
        if (!loginForm) {
            return;
        }

        const emailInput = document.getElementById('login-email');
        const passwordInput = document.getElementById('login-password');

        attachFormValidation(loginForm, [
            {
                input: emailInput,
                validate: () => (isValidEmail(emailInput.value) ? '' : 'Podaj poprawny adres e-mail.'),
            },
            {
                input: passwordInput,
                validate: () => {
                    if (passwordInput.value === '') {
                        return 'Podaj hasło.';
                    }
                    if (passwordInput.value.length > 72) {
                        return 'Hasło może mieć maksymalnie 72 znaki.';
                    }
                    return '';
                },
            },
        ]);
    }

    function initRegisterValidation() {
        const registerForm = document.getElementById('register');
        if (!registerForm) {
            return;
        }

        const nameInput = document.getElementById('register-name');
        const emailInput = document.getElementById('register-email');
        const passwordInput = document.getElementById('register-password');
        const confirmPasswordInput = document.getElementById('register-confirm-password');

        attachFormValidation(registerForm, [
            {
                input: nameInput,
                validate: () => {
                    const trimmed = nameInput.value.trim();
                    if (trimmed === '') {
                        return 'Podaj imię lub nick.';
                    }
                    if (trimmed.length > 100) {
                        return 'Imię lub nick może mieć maksymalnie 100 znaków.';
                    }
                    return '';
                },
            },
            {
                input: emailInput,
                validate: () => (isValidEmail(emailInput.value) ? '' : 'Podaj poprawny adres e-mail.'),
            },
            {
                input: passwordInput,
                validate: () => {
                    const value = passwordInput.value;
                    if (value.length < 8) {
                        return 'Hasło musi mieć co najmniej 8 znaków.';
                    }
                    if (value.length > 72) {
                        return 'Hasło może mieć maksymalnie 72 znaki.';
                    }
                    if (!/\p{L}/u.test(value) || !/\d/.test(value)) {
                        return 'Hasło musi zawierać co najmniej jedną literę i jedną cyfrę.';
                    }
                    return '';
                },
                onInputAlsoRevalidate: [confirmPasswordInput],
            },
            {
                input: confirmPasswordInput,
                validate: () => {
                    if (confirmPasswordInput.value === '') {
                        return 'Potwierdź hasło.';
                    }
                    if (confirmPasswordInput.value !== passwordInput.value) {
                        return 'Hasła nie są takie same.';
                    }
                    return '';
                },
            },
        ]);
    }

    initLoginValidation();
    initRegisterValidation();
})();
