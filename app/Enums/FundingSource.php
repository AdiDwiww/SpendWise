<?php

namespace App\Enums;

enum FundingSource: string
{
    case GroupCash = 'group_cash';
    case PersonalMoney = 'personal_money';
    case Advance = 'advance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::GroupCash => 'Kas Grup',
            self::PersonalMoney => 'Uang Pribadi Anggota',
            self::Advance => 'Dana Talangan',
            self::Other => 'Sumber Lainnya',
        };
    }
}
