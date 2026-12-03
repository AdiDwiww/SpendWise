<?php

namespace App\Enums;

enum SplitStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case SettledSelf = 'settled_self';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Sebagian',
            self::Paid => 'Lunas',
            self::SettledSelf => 'Dibayar Sendiri',
        };
    }
}
