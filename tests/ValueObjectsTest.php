<?php

declare(strict_types=1);

namespace Tests;

use App\Exception\ValidationException;
use App\ValueObject\CardContent;
use App\ValueObject\DeckMetadata;

final class ValueObjectsTest extends TestCase
{
    public function testValidDeckMetadataTrimsAndNormalizesEmptyDescription(): void
    {
        $metadata = new DeckMetadata('  Spanish A1  ', '   ', 'es', 'A1', 'published');

        $this->assertSame('Spanish A1', $metadata->title);
        $this->assertNull($metadata->description);
        $this->assertSame('es', $metadata->language);
        $this->assertSame('A1', $metadata->cefrLevel);
        $this->assertSame('published', $metadata->status);
    }

    public function testDeckMetadataRejectsInvalidLanguageCefrStatusAndBlankTitle(): void
    {
        $exception = $this->assertThrows(
            ValidationException::class,
            static fn () => new DeckMetadata('   ', null, 'xx', 'Z9', 'hidden'),
        );

        /** @var ValidationException $exception */
        $this->assertSame(4, count($exception->getErrors()));
    }

    public function testValidCardContentAndEquality(): void
    {
        $first = new CardContent('  hola  ', '  cześć  ', '  Hola amigo!  ');
        $second = new CardContent('hola', 'cześć', 'Hola amigo!');

        $this->assertTrue($first->equals($second));
        $this->assertSame('hola', $first->front);
        $this->assertSame('cześć', $first->back);
        $this->assertSame('Hola amigo!', $first->example);
    }

    public function testCardContentRejectsBlankFrontOrBackAndTooLongExample(): void
    {
        $longExample = str_repeat('a', 1001);

        $exception = $this->assertThrows(
            ValidationException::class,
            static fn () => new CardContent('', '   ', $longExample),
        );

        /** @var ValidationException $exception */
        $this->assertSame(3, count($exception->getErrors()));
    }
}
