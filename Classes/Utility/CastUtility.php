<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Utility;

/**
 * Narrows untyped values from database rows, settings, form options and Fluid arguments.
 * Scalars and null are cast exactly like a plain PHP cast; arrays and objects, which PHP would cast
 * to a meaningless result, fall back to the default.
 *
 * @api for the projects, not all methods are used inside the toolbox
 */
final class CastUtility
{
    public static function toInt(mixed $value, int $default = 0): int
    {
        return is_scalar($value) || null === $value ? (int)$value : $default;
    }

    public static function toFloat(mixed $value, float $default = 0.0): float
    {
        return is_scalar($value) || null === $value ? (float)$value : $default;
    }

    public static function toString(mixed $value, string $default = ''): string
    {
        return is_scalar($value) || null === $value || $value instanceof \Stringable ? (string)$value : $default;
    }

    /**
     * @return array<mixed>
     */
    public static function toArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * Database rows and TCA-style records only have string keys; core APIs return them as plain array.
     *
     * @return array<string, mixed>
     */
    public static function toRecord(mixed $value): array
    {
        return is_array($value) ? array_filter($value, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }
}
