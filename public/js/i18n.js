(() => {
    'use strict';

    let dictionary = {};
    const dataEl = document.getElementById('i18n-data');

    if (dataEl && dataEl.textContent) {
        try {
            const parsed = JSON.parse(dataEl.textContent);
            if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                dictionary = parsed;
            }
        } catch {
            dictionary = {};
        }
    }

    const locale = (document.documentElement.lang || 'pl').toLowerCase() === 'en' ? 'en' : 'pl';

    const t = (key, params = {}) => {
        const template = Object.prototype.hasOwnProperty.call(dictionary, key)
            ? String(dictionary[key])
            : String(key);

        if (!params || typeof params !== 'object') {
            return template;
        }

        return template.replace(/\{([a-zA-Z0-9_]+)\}/g, (match, name) => (
            Object.prototype.hasOwnProperty.call(params, name) ? String(params[name]) : match
        ));
    };

    window.VocabI18n = Object.freeze({
        locale,
        t,
    });
})();
