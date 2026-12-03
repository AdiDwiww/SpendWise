<?php

namespace App\Enums;

enum FinancialMode: string
{
    case SplitOnly = 'split_only';
    case CashTreasury = 'cash_treasury';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::SplitOnly => 'Mode Split Bill',
            self::CashTreasury => 'Mode Kas & Bendahara',
            self::Hybrid => 'Mode Fleksibel (Hybrid)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SplitOnly => 'Fokus membagi pengeluaran antaranggota dan melacak siapa berutang kepada siapa.',
            self::CashTreasury => 'Fokus pengelolaan kas grup, persetujuan pengeluaran oleh bendahara, dan reimbursement.',
            self::Hybrid => 'Mengaktifkan kas grup, split bill, dan reimbursement secara bersamaan.',
        };
    }

    /**
     * @return array{
     *     enable_split_bill: bool,
     *     enable_reimbursement: bool,
     *     enable_cash_management: bool,
     *     require_expense_approval: bool,
     *     allow_member_create_expense: bool,
     *     allow_member_invite: bool,
     *     allow_negative_cash: bool,
     *     default_split_method: string,
     *     allowed_funding_sources: array<int, string>
     * }
     */
    public function defaultSettings(): array
    {
        return match ($this) {
            self::SplitOnly => [
                'enable_split_bill' => true,
                'enable_reimbursement' => false,
                'enable_cash_management' => false,
                'require_expense_approval' => false,
                'allow_member_create_expense' => true,
                'allow_member_invite' => true,
                'allow_negative_cash' => false,
                'default_split_method' => SplitMethod::Equal->value,
                'allowed_funding_sources' => [
                    FundingSource::PersonalMoney->value,
                    FundingSource::Advance->value,
                    FundingSource::Other->value,
                ],
            ],
            self::CashTreasury => [
                'enable_split_bill' => false,
                'enable_reimbursement' => true,
                'enable_cash_management' => true,
                'require_expense_approval' => true,
                'allow_member_create_expense' => true,
                'allow_member_invite' => false,
                'allow_negative_cash' => false,
                'default_split_method' => SplitMethod::None->value,
                'allowed_funding_sources' => [
                    FundingSource::GroupCash->value,
                    FundingSource::PersonalMoney->value,
                    FundingSource::Advance->value,
                    FundingSource::Other->value,
                ],
            ],
            self::Hybrid => [
                'enable_split_bill' => true,
                'enable_reimbursement' => true,
                'enable_cash_management' => true,
                'require_expense_approval' => false,
                'allow_member_create_expense' => true,
                'allow_member_invite' => true,
                'allow_negative_cash' => false,
                'default_split_method' => SplitMethod::Equal->value,
                'allowed_funding_sources' => [
                    FundingSource::GroupCash->value,
                    FundingSource::PersonalMoney->value,
                    FundingSource::Advance->value,
                    FundingSource::Other->value,
                ],
            ],
        };
    }
}
