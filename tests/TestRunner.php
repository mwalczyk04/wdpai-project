<?php

declare(strict_types=1);

namespace Tests;

use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * Discovers and executes all public test* methods on registered TestCase instances.
 */
final class TestRunner
{
    /**
     * @param list<TestCase> $testCases
     */
    public function run(array $testCases): int
    {
        $passed = 0;
        $failed = 0;

        foreach ($testCases as $testCase) {
            $reflection = new ReflectionClass($testCase);
            $className = $reflection->getShortName();

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (!str_starts_with($method->getName(), 'test') || $method->isStatic()) {
                    continue;
                }

                $testName = $className . '::' . $method->getName();

                try {
                    $testCase->runTestMethod($method->getName());
                    $passed += 1;
                    echo "[PASS] {$testName}\n";
                } catch (Throwable $exception) {
                    $failed += 1;
                    echo "[FAIL] {$testName} — {$exception->getMessage()}\n";
                }
            }
        }

        echo sprintf("\nPassed: %d, Failed: %d\n", $passed, $failed);

        return $failed === 0 ? 0 : 1;
    }
}
