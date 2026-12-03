<?php

namespace App\Enums;

enum CashMovementType: string
{
    case OpeningBalance = 'opening_balance';
    case Income = 'income';
    case Contribution = 'contribution';
    case ExpenseCash = 'expense_cash';
    case ReimbursementPayout = 'reimbursement_payout';
    case SettlementIn = 'settlement_in';
    case Adjustment = 'adjustment';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::OpeningBalance => 'Saldo Awal',
            self::Income => 'Pemasukan Dana',
            self::Contribution => 'Kontribusi Anggota',
            self::ExpenseCash => 'Pengeluaran Kas',
            self::ReimbursementPayout => 'Pembayaran Reimbursement',
            self::SettlementIn => 'Pelunasan Masuk',
            self::Adjustment => 'Penyesuaian Saldo',
            self::Reversal => 'Pembatalan / Reversal',
        };
    }
}
