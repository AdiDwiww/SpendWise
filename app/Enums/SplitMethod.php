<?php

namespace App\Enums;

enum SplitMethod: string
{
    case None = 'none';
    case Equal = 'equal';
    case Custom = 'custom';
    case Percentage = 'percentage';
    case Shares = 'shares';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tanpa Pembagian',
            self::Equal => 'Bagi Rata (Equal)',
            self::Custom => 'Nominal Kustom',
            self::Percentage => 'Persentase (%)',
            self::Shares => 'Berdasarkan Bagian (Share)',
        };
    }
}
