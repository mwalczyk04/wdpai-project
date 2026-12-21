<?php

declare(strict_types=1);

namespace Tests;

use App\Service\CsrfService;
use App\Service\TranslationService;

final class CsrfAndTranslationTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCsrfTokenGenerationAndValidation(): void
    {
        $csrf = new CsrfService();
        $loginToken = $csrf->getToken('login');
        $deckToken = $csrf->getToken('deck_create');

        $this->assertTrue($loginToken !== '' && strlen($loginToken) === 64);
        $this->assertTrue($loginToken !== $deckToken, 'Different forms must receive different CSRF tokens.');
        $this->assertTrue($csrf->validateToken($loginToken, 'login'));
        $this->assertFalse($csrf->validateToken($deckToken, 'login'));
        $this->assertFalse($csrf->validateToken('', 'login'));
        $this->assertFalse($csrf->validateToken(null, 'login'));
        $this->assertFalse($csrf->validateToken('wrong', 'login'));
    }

    public function testTranslationInterpolatesParamsAndSwitchesLocale(): void
    {
        $translator = new TranslationService(false, null, 'pl');

        $this->assertSame('pl', $translator->getLocale());
        $this->assertSame('Cześć Michał, gotowy do nauki?', $translator->t('home.hero_greeting', ['name' => 'Michał']));
        $this->assertFalse($translator->setLocale('de'));
        $this->assertTrue($translator->setLocale('en'));
        $this->assertSame('en', $translator->getLocale());
        $this->assertSame('Hi Alex, ready to study?', $translator->t('home.hero_greeting', ['name' => 'Alex']));
        $this->assertSame('non.existent.key', $translator->t('non.existent.key'));
    }

    public function testPolishAndEnglishDictionariesHaveIdenticalKeys(): void
    {
        $pl = require dirname(__DIR__) . '/src/lang/pl.php';
        $en = require dirname(__DIR__) . '/src/lang/en.php';

        $missingInEn = array_keys(array_diff_key($pl, $en));
        $missingInPl = array_keys(array_diff_key($en, $pl));
        $emptyPl = array_keys(array_filter($pl, static fn (mixed $v): bool => !is_string($v) || trim($v) === ''));
        $emptyEn = array_keys(array_filter($en, static fn (mixed $v): bool => !is_string($v) || trim($v) === ''));

        $this->assertSame([], $missingInEn, 'Missing EN keys: ' . implode(', ', $missingInEn));
        $this->assertSame([], $missingInPl, 'Missing PL keys: ' . implode(', ', $missingInPl));
        $this->assertSame([], $emptyPl, 'Empty PL keys: ' . implode(', ', $emptyPl));
        $this->assertSame([], $emptyEn, 'Empty EN keys: ' . implode(', ', $emptyEn));
    }

    public function testLocalizedFormattingForCardsAndReplies(): void
    {
        $pl = new TranslationService(false, null, 'pl');
        $en = new TranslationService(false, null, 'en');

        $this->assertSame('1 karta', $pl->formatCardCount(1));
        $this->assertSame('3 karty', $pl->formatCardCount(3));
        $this->assertSame('5 kart', $pl->formatCardCount(5));
        $this->assertSame('1 odpowiedź', $pl->formatReplyCount(1));
        $this->assertSame('4 odpowiedzi', $pl->formatReplyCount(4));

        $this->assertSame('1 card', $en->formatCardCount(1));
        $this->assertSame('3 cards', $en->formatCardCount(3));
        $this->assertSame('1 reply', $en->formatReplyCount(1));
        $this->assertSame('4 replies', $en->formatReplyCount(4));
    }
}
