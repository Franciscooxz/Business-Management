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

    public static function of(string|int|float|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return self::zero();
        }

        if (is_int($amount)) {
            return bcadd((string) $amount, '0', self::SCALE);
        }

        if (is_float($amount)) {
            $amount = number_format($amount, self::SCALE + 4, '.', '');
        }

        $normalized = trim((string) $amount);
        if (! preg_match('/^-?\d+(\.\d+)?$/', $normalized)) {
            throw new InvalidArgumentException('Importe inválido.');
        }

        return self::round($normalized);
    }

    public static function zero(): string
    {
        return '0.00';
    }

    public static function add(string $left, string $right): string
    {
        return bcadd(self::of($left), self::of($right), self::SCALE);
    }

    public static function sub(string $left, string $right): string
    {
        return bcsub(self::of($left), self::of($right), self::SCALE);
    }

    public static function mul(string $left, string $right): string
    {
        return self::round(bcmul(self::of($left), self::of($right), self::SCALE + 4));
    }

    public static function cmp(string $left, string $right): int
    {
        return bccomp(self::of($left), self::of($right), self::SCALE);
    }

    public static function equals(string|int|float|null $left, string|int|float|null $right): bool
    {
        return self::cmp(self::of($left), self::of($right)) === 0;
    }

    public static function round(string $amount): string
    {
        $negative = str_starts_with($amount, '-');
        $value = $negative ? substr($amount, 1) : $amount;

        if (! str_contains($value, '.')) {
            $rounded = bcadd($value, '0', self::SCALE);
        } else {
            $increment = '0.'.str_repeat('0', self::SCALE).'5';
            $bumped = bcadd($value, $increment, self::SCALE + 1);
            [$whole, $fraction] = explode('.', $bumped, 2);
            $fraction = substr(str_pad($fraction, self::SCALE, '0'), 0, self::SCALE);
            $rounded = $whole.'.'.$fraction;
        }

        if ($negative && bccomp($rounded, '0', self::SCALE) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }
}
