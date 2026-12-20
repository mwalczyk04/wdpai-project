<?php

declare(strict_types=1);

$envString = static function (string $key, string $default): string {
    $value = getenv($key);

    return is_string($value) && trim($value) !== '' ? trim($value) : $default;
};

$envInt = static function (string $key, int $default): int {
    $value = getenv($key);

    return is_string($value) && ctype_digit(trim($value)) ? (int) trim($value) : $default;
};

if (!defined('DB_USERNAME')) {
    define('DB_USERNAME', $envString('DB_USERNAME', 'docker'));
}
if (!defined('DB_PASSWORD')) {
    define('DB_PASSWORD', $envString('DB_PASSWORD', 'docker'));
}
if (!defined('DB_HOST')) {
    define('DB_HOST', $envString('DB_HOST', 'db'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', $envInt('DB_PORT', 5432));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', $envString('DB_NAME', 'db'));
}

if (!defined('MAIL_HOST')) {
    define('MAIL_HOST', $envString('MAIL_HOST', 'mailpit'));
}
if (!defined('MAIL_PORT')) {
    define('MAIL_PORT', $envInt('MAIL_PORT', 1025));
}
if (!defined('MAIL_FROM')) {
    define('MAIL_FROM', $envString('MAIL_FROM', 'noreply@vocabhub.local'));
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', $envString('MAIL_FROM_NAME', 'VocabHub'));
}
