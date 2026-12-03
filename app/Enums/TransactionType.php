<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Contribution = 'contribution';
    case Reimbursement = 'reimbursement';
    case Settlement = 'settlement';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Pemasukan',
            self::Expense => 'Pengeluaran',
            self::Contribution => 'Kontribusi Anggota',
            self::Reimbursement => 'Pembayaran Reimbursement',
            self::Settlement => 'Penyelesaian Split Bill',
            self::Adjustment => 'Penyesuaian Saldo',
        };
    }

    public function isCashInflow(): bool
    {
        return match ($this) {
            self::Income, self::Contribution => true,
            default => false,
        };
    }
}
