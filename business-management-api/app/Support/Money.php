<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Importes con escala 2 y redondeo half-up.
 * La representación autoritativa es una cadena decimal, no un float.
 */
final class Money
{
    public const SCALE = 2;

    public static function of(string|int|float|null $amount, int $scale = self::SCALE): string
    {
        if ($amount === null || $amount === '') {
            return self::zero($scale);
        }

        if (is_int($amount)) {
            return bcadd((string) $amount, '0', $scale);
        }

        if (is_float($amount)) {
            $amount = number_format($amount, $scale + 4, '.', '');
        }

        $normalized = trim((string) $amount);
        if (! preg_match('/^-?\d+(\.\d+)?$/', $normalized)) {
            throw new InvalidArgumentException('Importe inválido.');
        }

        return self::round($normalized, $scale);
    }

    public static function zero(int $scale = self::SCALE): string
    {
        return bcadd('0', '0', $scale);
    }

    public static function add(string $left, string $right, int $scale = self::SCALE): string
    {
        return bcadd(self::of($left, $scale), self::of($right, $scale), $scale);
    }

    public static function sub(string $left, string $right, int $scale = self::SCALE): string
    {
        return bcsub(self::of($left, $scale), self::of($right, $scale), $scale);
    }

    public static function mul(string $left, string $right, int $scale = self::SCALE): string
    {
        return self::round(bcmul(self::of($left, $scale), self::of($right, $scale), $scale + 4), $scale);
    }

    public static function div(string $left, string $right, int $scale = self::SCALE): string
    {
        if (bccomp(self::of($right, $scale), '0', $scale) === 0) {
            return self::zero($scale);
        }

        return self::round(bcdiv(self::of($left, $scale + 4), self::of($right, $scale + 4), $scale + 4), $scale);
    }

    public static function cmp(string $left, string $right, int $scale = self::SCALE): int
    {
        return bccomp(self::of($left, $scale), self::of($right, $scale), $scale);
    }

    public static function equals(string|int|float|null $left, string|int|float|null $right, int $scale = self::SCALE): bool
    {
        return self::cmp(self::of($left, $scale), self::of($right, $scale), $scale) === 0;
    }

    public static function round(string $amount, int $scale = self::SCALE): string
    {
        $negative = str_starts_with($amount, '-');
        $value = $negative ? substr($amount, 1) : $amount;

        if (! str_contains($value, '.')) {
            $rounded = bcadd($value, '0', $scale);
        } else {
            $increment = '0.'.str_repeat('0', $scale).'5';
            $bumped = bcadd($value, $increment, $scale + 1);
            [$whole, $fraction] = explode('.', $bumped, 2);
            $fraction = substr(str_pad($fraction, $scale, '0'), 0, $scale);
            $rounded = $whole.'.'.$fraction;
        }

        if ($negative && bccomp($rounded, '0', $scale) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }
}
