<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Tests\Unit\Utility;

use MoveElevator\Typo3Toolbox\Utility\CastUtility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class CastUtilityTest extends UnitTestCase
{
    /**
     * @return iterable<string, array{mixed, int}>
     */
    public static function intProvider(): iterable
    {
        yield 'int' => [42, 42];
        yield 'numeric string' => ['42', 42];
        yield 'float' => [4.9, 4];
        yield 'bool' => [true, 1];
        yield 'null' => [null, 0];
        yield 'non-numeric string' => ['abc', 0];
        yield 'array' => [[1], -1];
        yield 'object' => [new \stdClass(), -1];
    }

    #[Test]
    #[DataProvider('intProvider')]
    public function toIntCastsScalarsAndFallsBackForArraysAndObjects(mixed $value, int $expected): void
    {
        self::assertSame($expected, CastUtility::toInt($value, -1));
    }

    /**
     * @return iterable<string, array{mixed, float}>
     */
    public static function floatProvider(): iterable
    {
        yield 'float' => [1.5, 1.5];
        yield 'numeric string' => ['2.25', 2.25];
        yield 'int' => [3, 3.0];
        yield 'null' => [null, 0.0];
        yield 'array' => [[1.5], -1.0];
    }

    #[Test]
    #[DataProvider('floatProvider')]
    public function toFloatCastsScalarsAndFallsBackForArraysAndObjects(mixed $value, float $expected): void
    {
        self::assertSame($expected, CastUtility::toFloat($value, -1.0));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function stringProvider(): iterable
    {
        $stringable = new class () implements \Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        };

        yield 'string' => ['text', 'text'];
        yield 'int' => [42, '42'];
        yield 'bool' => [true, '1'];
        yield 'null' => [null, ''];
        yield 'stringable' => [$stringable, 'stringable'];
        yield 'array' => [['text'], 'default'];
        yield 'object' => [new \stdClass(), 'default'];
    }

    #[Test]
    #[DataProvider('stringProvider')]
    public function toStringCastsScalarsAndStringablesAndFallsBackOtherwise(mixed $value, string $expected): void
    {
        self::assertSame($expected, CastUtility::toString($value, 'default'));
    }

    #[Test]
    public function toArrayKeepsArraysAndReturnsAnEmptyArrayOtherwise(): void
    {
        self::assertSame([1, 'a' => 2], CastUtility::toArray([1, 'a' => 2]));
        self::assertSame([], CastUtility::toArray('text'));
        self::assertSame([], CastUtility::toArray(null));
    }

    #[Test]
    public function toRecordKeepsOnlyStringKeys(): void
    {
        self::assertSame(['uid' => 1, 'title' => 'x'], CastUtility::toRecord(['uid' => 1, 0 => 'dropped', 'title' => 'x']));
        self::assertSame([], CastUtility::toRecord('text'));
    }
}
