<?php

namespace App\Support\Accounting;

use InvalidArgumentException;

final class Money
{
    public const INTERNAL_SCALE = 8;

    /**
     * Normalize numeric input to a fixed decimal string without scientific notation.
     */
    public static function normalize(string|int|float|null $value, int $scale = self::INTERNAL_SCALE): string
    {
        if ($value === null || $value === '') {
            return bcadd('0', '0', $scale);
        }

        if (is_int($value)) {
            return bcadd((string) $value, '0', $scale);
        }

        $str = trim((string) $value);
        if (! preg_match('/^[+-]?\d+(\.\d+)?$/', $str)) {
            if (is_float($value)) {
                $str = number_format($value, $scale, '.', '');
            } else {
                throw new InvalidArgumentException("Invalid decimal monetary value: {$str}");
            }
        }

        return bcadd($str, '0', $scale);
    }

    public static function add(string|int|float|null $a, string|int|float|null $b, int $scale = 2): string
    {
        return bcadd(
            self::normalize($a, max($scale, self::INTERNAL_SCALE)),
            self::normalize($b, max($scale, self::INTERNAL_SCALE)),
            $scale
        );
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b, int $scale = 2): string
    {
        return bcsub(
            self::normalize($a, max($scale, self::INTERNAL_SCALE)),
            self::normalize($b, max($scale, self::INTERNAL_SCALE)),
            $scale
        );
    }

    public static function mul(string|int|float|null $a, string|int|float|null $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcmul(
            self::normalize($a, self::INTERNAL_SCALE),
            self::normalize($b, self::INTERNAL_SCALE),
            $scale
        );
    }

    public static function div(string|int|float|null $a, string|int|float|null $b, int $scale = self::INTERNAL_SCALE): string
    {
        $divisor = self::normalize($b, self::INTERNAL_SCALE);
        if (bccomp($divisor, '0', self::INTERNAL_SCALE) === 0) {
            throw new InvalidArgumentException('Division by zero in Money::div().');
        }

        return bcdiv(
            self::normalize($a, self::INTERNAL_SCALE),
            $divisor,
            $scale
        );
    }

    public static function comp(string|int|float|null $a, string|int|float|null $b, int $scale = 2): int
    {
        return bccomp(
            self::normalize($a, $scale),
            self::normalize($b, $scale),
            $scale
        );
    }

    /**
     * Half-up decimal rounding using pure string/bcmath operations.
     */
    public static function round(string|int|float|null $value, int $scale = 2): string
    {
        $normalized = self::normalize($value, $scale + 4);
        $isNegative = str_starts_with($normalized, '-');
        $unsigned = ltrim($normalized, '+-');

        $halfUnit = '0.' . str_repeat('0', $scale) . '5';
        $roundedUnsigned = bcadd($unsigned, $halfUnit, $scale);

        if ($isNegative && bccomp($roundedUnsigned, '0', $scale) !== 0) {
            return '-' . $roundedUnsigned;
        }

        return $roundedUnsigned;
    }

    /**
     * Convert a transaction-currency amount into base ETB (2 decimal places, HALF_UP).
     */
    public static function convertToBase(string|int|float|null $amount, string|int|float|null $exchangeRate, int $scale = 2): string
    {
        $product = self::mul($amount, $exchangeRate, self::INTERNAL_SCALE);

        return self::round($product, $scale);
    }

    public static function percentageOf(string|int|float|null $base, string|int|float|null $ratePercent, int $scale = 2): string
    {
        $raw = self::div(self::mul($base, $ratePercent, self::INTERNAL_SCALE), '100', self::INTERNAL_SCALE);

        return self::round($raw, $scale);
    }
}
