<?php

namespace App\Support;

class Money
{
    public static function toCents(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function format(float|int|string|null $amount, string $currency = 'IDR'): string
    {
        $numeric = (float) ($amount ?? 0);
        $prefix = strtoupper($currency) === 'IDR' ? 'Rp ' : strtoupper($currency).' ';

        $hasDecimals = abs($numeric - round($numeric)) >= 0.005;

        return $prefix.number_format($numeric, $hasDecimals ? 2 : 0, ',', '.');
    }

    public static function formatCompact(float|int|string|null $amount, string $currency = 'IDR'): string
    {
        $numeric = (float) ($amount ?? 0);
        $abs = abs($numeric);
        $sign = $numeric < 0 ? '-' : '';
        $prefix = strtoupper($currency) === 'IDR' ? 'Rp ' : strtoupper($currency).' ';

        if ($abs >= 1_000_000_000) {
            return $sign.$prefix.number_format($abs / 1_000_000_000, 1, ',', '.').' M';
        }

        if ($abs >= 1_000_000) {
            return $sign.$prefix.number_format($abs / 1_000_000, 1, ',', '.').' Jt';
        }

        if ($abs >= 1_000) {
            return $sign.$prefix.number_format($abs / 1_000, 0, ',', '.').' Rb';
        }

        return $sign.$prefix.number_format($abs, 0, ',', '.');
    }
}
