<?php
$activeLocale = (string) ($locale ?? 'pl');
$switcherCsrfToken = (string) ($localeCsrfToken ?? '');
$rawReturnTo = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$returnTo = ($rawReturnTo !== '' && str_starts_with($rawReturnTo, '/') && !str_starts_with($rawReturnTo, '//'))
    ? $rawReturnTo
    : '/';
?>
<form
    method="post"
    action="/locale"
    class="locale-switcher"
    role="group"
    aria-label="<?= htmlspecialchars($t('nav.locale_group_label'), ENT_QUOTES, 'UTF-8') ?>"
>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($switcherCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
    <button
        type="submit"
        name="locale"
        value="pl"
        class="locale-btn<?= $activeLocale === 'pl' ? ' is-active' : '' ?>"
        aria-pressed="<?= $activeLocale === 'pl' ? 'true' : 'false' ?>"
        aria-label="<?= htmlspecialchars($t('nav.locale_pl_label'), ENT_QUOTES, 'UTF-8') ?>"
    >PL</button>
    <span class="locale-sep" aria-hidden="true">|</span>
    <button
        type="submit"
        name="locale"
        value="en"
        class="locale-btn<?= $activeLocale === 'en' ? ' is-active' : '' ?>"
        aria-pressed="<?= $activeLocale === 'en' ? 'true' : 'false' ?>"
        aria-label="<?= htmlspecialchars($t('nav.locale_en_label'), ENT_QUOTES, 'UTF-8') ?>"
    >EN</button>
</form>
