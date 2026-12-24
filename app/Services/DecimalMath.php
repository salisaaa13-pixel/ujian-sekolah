<?php

namespace App\Services;

/**
 * Exact decimal arithmetic helpers using BCMath (Rules R45-R46).
 */
class DecimalMath
{
    public static function add(string $a, string $b, int $scale = 2): string
    {
        return bcadd($a, $b, $scale);
    }

    public static function comp(string $a, string $b, int $scale = 2): int
    {
        return bccomp($a, $b, $scale);
    }

    /**
     * Compute round_half_up((total / max) * 100, 2).
     */
    public static function normalizedScore(string $totalPoints, string $maxPoints): string
    {
        if (bccomp($maxPoints, '0', 6) <= 0) {
            return '0.00';
        }

        $scaled = bcdiv(bcmul($totalPoints, '100', 8), $maxPoints, 6);

        return self::roundHalfUp($scaled, 2);
    }

    public static function roundHalfUp(string $value, int $scale = 2): string
    {
        $negative = str_starts_with($value, '-');
        $abs = ltrim($value, '-');
        $factor = '0.' . str_repeat('0', $scale) . '5';
        $rounded = bcadd($abs, $factor, $scale);

        return ($negative && bccomp($rounded, '0', $scale) !== 0 ? '-' : '') . $rounded;
    }

    public static function isValidDecimalScale2(string|int|float $value): bool
    {
        return preg_match('/^\d+(\.\d{1,2})?$/', trim((string) $value)) === 1;
    }
}
