<?php

namespace App\Enums;

enum GroupRole: string
{
    case Owner = 'owner';
    case Treasurer = 'treasurer';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik Grup',
            self::Treasurer => 'Bendahara',
            self::Member => 'Anggota',
        };
    }

    public function canManageFinances(): bool
    {
        return match ($this) {
            self::Owner, self::Treasurer => true,
            self::Member => false,
        };
    }

    public function canManageGroup(): bool
    {
        return $this === self::Owner;
    }
}
