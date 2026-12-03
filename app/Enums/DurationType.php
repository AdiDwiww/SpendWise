<?php

namespace App\Enums;

enum DurationType: string
{
    case Ongoing = 'ongoing';
    case Temporary = 'temporary';

    public function label(): string
    {
        return match ($this) {
            self::Ongoing => 'Jangka Panjang',
            self::Temporary => 'Sementara (Acara / Periode)',
        };
    }
}
