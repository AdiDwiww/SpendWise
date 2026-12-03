<?php

namespace App\Enums;

enum GroupMemberStatus: string
{
    case Active = 'active';
    case Left = 'left';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Left => 'Keluar',
            self::Removed => 'Dikeluarkan',
        };
    }
}
