<?php
$publicDir = dirname(__DIR__);
$versionedAsset = static function (string $path) use ($publicDir): string {
    if (str_starts_with($path, '/') && !str_contains($path, '?')) {
        $fullPath = $publicDir . $path;
        if (is_file($fullPath)) {
            return $path . '?v=' . filemtime($fullPath);
        }
    }

    return $path;
};
$activeLocale = (string) ($locale ?? 'pl');
$jsDict = is_array($jsTranslations ?? null) ? $jsTranslations : [];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($activeLocale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'VocabHub', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($versionedAsset('/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($styles) && is_array($styles)): ?>
        <?php foreach ($styles as $style): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($versionedAsset((string) $style), ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('theme');
                const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
                const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = hasSavedTheme ? savedTheme : (systemPrefersDark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    <script id="i18n-data" type="application/json"><?= json_encode($jsDict, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
    <script src="<?= htmlspecialchars($versionedAsset('/js/i18n.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($versionedAsset('/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($versionedAsset('/js/user-menu.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php if (!empty($scripts) && is_array($scripts)): ?>
        <?php foreach ($scripts as $script): ?>
            <script src="<?= htmlspecialchars($versionedAsset((string) $script), ENT_QUOTES, 'UTF-8') ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <a href="#main-content" class="skip-link"><?= htmlspecialchars(isset($t) ? $t('nav.skip_to_content') : 'Przejdź do treści', ENT_QUOTES, 'UTF-8') ?></a>
    <?php if (!($hideHeader ?? false)): ?>
        <?php include __DIR__ . '/components/header.html.php'; ?>
    <?php endif; ?>

    <?= $content ?>
</body>
</html>
