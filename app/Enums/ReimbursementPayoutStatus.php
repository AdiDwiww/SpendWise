<?php

namespace App\Enums;

enum ReimbursementPayoutStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Diganti',
            self::Paid => 'Sudah Diganti',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
