<?php

declare(strict_types=1);

namespace Tests;

use RuntimeException;
use Throwable;

final class AssertionFailedException extends RuntimeException
{
}

/**
 * Base class for zero-dependency OOP unit tests.
 */
abstract class TestCase
{
    protected function setUp(): void
    {
    }

    protected function tearDown(): void
    {
    }

    public function runTestMethod(string $method): void
    {
        $this->setUp();

        try {
            $this->{$method}();
        } finally {
            $this->tearDown();
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $prefix = $message !== '' ? $message . ' ' : '';
            throw new AssertionFailedException(sprintf(
                '%sExpected %s, got %s.',
                $prefix,
                var_export($expected, true),
                var_export($actual, true),
            ));
        }
    }

    protected function assertTrue(bool $condition, string $message = ''): void
    {
        if (!$condition) {
            throw new AssertionFailedException($message !== '' ? $message : 'Expected condition to be true.');
        }
    }

    protected function assertFalse(bool $condition, string $message = ''): void
    {
        if ($condition) {
            throw new AssertionFailedException($message !== '' ? $message : 'Expected condition to be false.');
        }
    }

    protected function assertNull(mixed $value, string $message = ''): void
    {
        if ($value !== null) {
            $prefix = $message !== '' ? $message . ' ' : '';
            throw new AssertionFailedException($prefix . 'Expected null, got ' . var_export($value, true) . '.');
        }
    }

    protected function assertNotNull(mixed $value, string $message = ''): void
    {
        if ($value === null) {
            throw new AssertionFailedException($message !== '' ? $message : 'Expected value not to be null.');
        }
    }

    protected function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            $prefix = $message !== '' ? $message . ' ' : '';
            throw new AssertionFailedException(sprintf(
                '%sExpected string to contain %s, got %s.',
                $prefix,
                var_export($needle, true),
                var_export($haystack, true),
            ));
        }
    }

    /**
     * @param class-string<Throwable> $expectedClass
     */
    protected function assertThrows(string $expectedClass, callable $callback, string $message = ''): Throwable
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            if ($exception instanceof $expectedClass) {
                return $exception;
            }

            $prefix = $message !== '' ? $message . ' ' : '';
            throw new AssertionFailedException(sprintf(
                '%sExpected exception %s, got %s: %s',
                $prefix,
                $expectedClass,
                $exception::class,
                $exception->getMessage(),
            ), previous: $exception);
        }

        $prefix = $message !== '' ? $message . ' ' : '';
        throw new AssertionFailedException(sprintf('%sExpected exception %s was not thrown.', $prefix, $expectedClass));
    }
}
