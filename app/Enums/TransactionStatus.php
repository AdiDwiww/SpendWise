<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Paid = 'paid';
    case Reimbursed = 'reimbursed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Paid => 'Dibayar',
            self::Reimbursed => 'Diganti (Reimbursed)',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isFinalized(): bool
    {
        return match ($this) {
            self::Approved, self::Paid, self::Reimbursed => true,
            default => false,
        };
    }

    public function countsTowardExpense(): bool
    {
        return match ($this) {
            self::Approved, self::Paid, self::Reimbursed => true,
            default => false,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 border-amber-300',
            self::Approved => 'bg-lime-200 text-neutral-900 border-lime-400',
            self::Paid, self::Reimbursed => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::Rejected, self::Cancelled => 'bg-rose-100 text-rose-800 border-rose-300',
        };
    }
}
