<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

/**
 * Manages PL/EN interface translations, locale persistence, and localized formatting.
 */
final class TranslationService
{
    public const string DEFAULT_LOCALE = 'pl';

    /** @var list<string> */
    public const array ALLOWED_LOCALES = ['pl', 'en'];

    public const string COOKIE_NAME = 'vocabhub_locale';

    private string $langDir;
    private string $locale;

    /** @var array<string, array<string, string>> */
    private array $dictionaries = [];

    public function __construct(
        private bool $isHttps = false,
        ?string $langDir = null,
        ?string $initialLocale = null,
    ) {
        $this->langDir = $langDir ?? dirname(__DIR__) . '/lang';
        $this->locale = $this->resolveLocale($initialLocale);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function isAllowed(string $locale): bool
    {
        return in_array(strtolower(trim($locale)), self::ALLOWED_LOCALES, true);
    }

    public function setLocale(string $locale): bool
    {
        $normalized = strtolower(trim($locale));
        if (!in_array($normalized, self::ALLOWED_LOCALES, true)) {
            return false;
        }

        $this->locale = $normalized;

        if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
            $_SESSION['locale'] = $normalized;
        }

        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, $normalized, [
                'expires' => time() + 31536000,
                'path' => '/',
                'secure' => $this->isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        return true;
    }

    /**
     * @param array<string, int|float|string> $params
     */
    public function t(string $key, array $params = []): string
    {
        $active = $this->loadDictionary($this->locale);
        $fallback = $this->locale === self::DEFAULT_LOCALE
            ? $active
            : $this->loadDictionary(self::DEFAULT_LOCALE);

        $template = $active[$key] ?? $fallback[$key] ?? $key;

        if ($params === []) {
            return $template;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * @return array<string, string>
     */
    public function getJsTranslations(): array
    {
        $dictionary = $this->loadDictionary($this->locale);
        $fallback = $this->locale === self::DEFAULT_LOCALE
            ? $dictionary
            : $this->loadDictionary(self::DEFAULT_LOCALE);

        $merged = array_merge($fallback, $dictionary);
        $result = [];

        foreach ($merged as $key => $value) {
            if (str_starts_with($key, 'js.')) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public function formatCardCount(int $count): string
    {
        if ($this->locale === 'en') {
            return $count === 1
                ? $this->t('common.card_one', ['count' => $count])
                : $this->t('common.card_many', ['count' => $count]);
        }

        if ($count === 1) {
            return $this->t('common.card_one', ['count' => $count]);
        }

        $mod10 = $count % 10;
        $mod100 = $count % 100;
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return $this->t('common.card_few', ['count' => $count]);
        }

        return $this->t('common.card_many', ['count' => $count]);
    }

    public function formatReplyCount(int $count): string
    {
        if ($count === 1) {
            return $this->t('forum.reply_one', ['count' => $count]);
        }

        return $this->t('forum.reply_many', ['count' => $count]);
    }

    public function formatRelativeTime(?DateTimeImmutable $date): string
    {
        if ($date === null) {
            return $this->t('time.just_now');
        }

        $diff = time() - $date->getTimestamp();
        if ($diff < 60) {
            return $this->t('time.just_now');
        }

        $minutes = (int) floor($diff / 60);
        if ($minutes < 60) {
            return $this->t('time.minutes_ago', ['count' => $minutes]);
        }

        $hours = (int) floor($diff / 3600);
        if ($hours < 24) {
            return $this->t('time.hours_ago', ['count' => $hours]);
        }

        $days = (int) floor($diff / 86400);
        if ($days <= 7) {
            return $days === 1
                ? $this->t('time.day_ago')
                : $this->t('time.days_ago', ['count' => $days]);
        }

        return $this->locale === 'en'
            ? $date->format('Y-m-d')
            : $date->format('d.m.Y');
    }

    public function formatNextReviewLabel(
        ?DateTimeImmutable $nextReviewAt,
        ?DateTimeImmutable $now = null,
    ): ?string {
        if ($nextReviewAt === null) {
            return null;
        }

        $reference = $now ?? new DateTimeImmutable();
        $diffSeconds = $nextReviewAt->getTimestamp() - $reference->getTimestamp();
        if ($diffSeconds <= 0) {
            return $this->t('time.today');
        }

        $dateFormat = $this->locale === 'en' ? 'Y-m-d' : 'd.m.Y';
        $formattedDate = $nextReviewAt->format($dateFormat);
        $days = (int) ceil($diffSeconds / 86400);

        if ($days <= 1) {
            return $this->t('time.tomorrow', ['date' => $formattedDate]);
        }

        if ($days <= 7) {
            return $this->t('time.in_days', ['count' => $days, 'date' => $formattedDate]);
        }

        return $formattedDate;
    }

    public function getLanguageLabel(string $code): string
    {
        $key = 'lang.' . $code;
        $label = $this->t($key);

        return $label !== $key ? $label : strtoupper($code);
    }

    public function getStatusLabel(string $status): string
    {
        $key = 'status.' . $status;
        $label = $this->t($key);

        return $label !== $key ? $label : $status;
    }

    public function getCategoryLabel(string $category): string
    {
        $key = 'category.' . $category;
        $label = $this->t($key);

        return $label !== $key ? $label : $category;
    }

    public function getShortDescription(?string $description, int $maxLength = 80): string
    {
        if ($description === null || $description === '') {
            return $this->t('common.no_description');
        }

        if (mb_strlen($description) <= $maxLength) {
            return $description;
        }

        return rtrim(mb_substr($description, 0, $maxLength)) . '...';
    }

    private function resolveLocale(?string $initialLocale): string
    {
        if (is_string($initialLocale)) {
            $normalized = strtolower(trim($initialLocale));
            if (in_array($normalized, self::ALLOWED_LOCALES, true)) {
                return $normalized;
            }
        }

        $sessionLocale = $_SESSION['locale'] ?? null;
        if (is_string($sessionLocale)) {
            $normalized = strtolower(trim($sessionLocale));
            if (in_array($normalized, self::ALLOWED_LOCALES, true)) {
                return $normalized;
            }
        }

        $cookieLocale = $_COOKIE[self::COOKIE_NAME] ?? null;
        if (is_string($cookieLocale)) {
            $normalized = strtolower(trim($cookieLocale));
            if (in_array($normalized, self::ALLOWED_LOCALES, true)) {
                return $normalized;
            }
        }

        return self::DEFAULT_LOCALE;
    }

    /**
     * @return array<string, string>
     */
    private function loadDictionary(string $locale): array
    {
        if (isset($this->dictionaries[$locale])) {
            return $this->dictionaries[$locale];
        }

        $filePath = $this->langDir . '/' . $locale . '.php';
        if (!is_file($filePath)) {
            return $this->dictionaries[$locale] = [];
        }

        $loaded = require $filePath;
        if (!is_array($loaded)) {
            return $this->dictionaries[$locale] = [];
        }

        $dictionary = [];
        foreach ($loaded as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $dictionary[$key] = $value;
            }
        }

        return $this->dictionaries[$locale] = $dictionary;
    }
}
