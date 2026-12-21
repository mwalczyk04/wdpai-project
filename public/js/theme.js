const storageKey = 'theme';
const themeToggle = document.getElementById('theme-toggle') || document.querySelector('.theme-toggle');
const colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

function getCurrentTheme() {
    return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
}

function getSavedTheme() {
    try {
        const theme = localStorage.getItem(storageKey);
        return theme === 'light' || theme === 'dark' ? theme : null;
    } catch (error) {
        return null;
    }
}

function saveTheme(theme) {
    try {
        localStorage.setItem(storageKey, theme);
    } catch (error) {
    }
}

function syncThemeToggle() {
    if (!themeToggle) {
        return;
    }

    const isDark = getCurrentTheme() === 'dark';
    const label = window.VocabI18n
        ? window.VocabI18n.t(isDark ? 'js.theme.enable_light' : 'js.theme.enable_dark')
        : (isDark ? 'Włącz jasny motyw' : 'Włącz ciemny motyw');
    themeToggle.setAttribute('aria-pressed', String(isDark));
    themeToggle.setAttribute('aria-label', label);
    
    const icon = document.createElement('i');
    icon.className = isDark ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
    icon.setAttribute('aria-hidden', 'true');
    themeToggle.replaceChildren(icon);
}

function setTheme(theme, remember = true) {
    document.documentElement.dataset.theme = theme;

    if (remember) {
        saveTheme(theme);
    }

    syncThemeToggle();
}

themeToggle?.addEventListener('click', () => {
    const nextTheme = getCurrentTheme() === 'dark' ? 'light' : 'dark';
    setTheme(nextTheme);
});

colorSchemeQuery.addEventListener('change', (event) => {
    if (getSavedTheme() !== null) {
        return;
    }
    setTheme(event.matches ? 'dark' : 'light', false);
});


syncThemeToggle();