<?php

namespace App\Enums;

enum GroupType: string
{
    case SplitBill = 'split_bill';
    case Circle = 'circle';
    case Committee = 'committee';
    case Trip = 'trip';
    case Personal = 'personal';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::SplitBill => 'Split Bill',
            self::Circle => 'Circle Pertemanan',
            self::Committee => 'Kepanitiaan',
            self::Trip => 'Perjalanan / Trip',
            self::Personal => 'Personal / Berdua',
            self::Custom => 'Kustom',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SplitBill => 'Bagi tagihan makan, nongkrong, atau pengeluaran patungan cepat.',
            self::Circle => 'Kelola kas dan patungan rutin circle pertemanan atau teman kos.',
            self::Committee => 'Pengelolaan kas kepanitiaan, persetujuan bendahara, dan reimbursement.',
            self::Trip => 'Perjalanan atau liburan dengan kas bersama maupun split biaya.',
            self::Personal => 'Ruang keuangan bersama dua orang atau pasangan.',
            self::Custom => 'Sesuaikan fitur kas, split bill, dan reimbursement secara bebas.',
        };
    }

    public function defaultFinancialMode(): FinancialMode
    {
        return match ($this) {
            self::SplitBill, self::Personal => FinancialMode::SplitOnly,
            self::Committee => FinancialMode::CashTreasury,
            self::Circle, self::Trip, self::Custom => FinancialMode::Hybrid,
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::SplitBill, self::Trip => 'lime',
            self::Committee => 'obsidian',
            self::Circle, self::Personal => 'amber',
            self::Custom => 'orange',
        };
    }
}
