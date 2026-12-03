<?php

namespace Database\Seeders;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\FundingSource;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupRole;
use App\Enums\GroupType;
use App\Enums\SplitMethod;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\GroupService;
use App\Services\ReimbursementService;
use App\Services\SplitCalculationService;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $groupService = app(GroupService::class);
        $transactionService = app(TransactionService::class);
        $reimbursementService = app(ReimbursementService::class);
        $splitService = app(SplitCalculationService::class);

        $adi = User::query()->firstOrCreate(
            ['email' => 'adikhacili@gmail.com'],
            ['name' => 'Adi Dwi kurniawan', 'password' => '12345678'],
        );

        $ghalib = User::query()->firstOrCreate(
            ['email' => 'Ghalib@gmail.com'],
            ['name' => 'Sulthan Ghalib', 'password' => '12345678'],
        );

        $hadi = User::query()->firstOrCreate(
            ['email' => 'IslahulHadi@gmail.com'],
            ['name' => 'Islahul Hadi', 'password' => '12345678'],
        );

        $catFood = Category::query()->where('slug', 'food')->first();
        $catShopping = Category::query()->where('slug', 'shopping')->first();
        $catTransport = Category::query()->where('slug', 'transport')->first();
        $catDining = Category::query()->where('slug', 'dining')->first();
        $catSponsor = Category::query()->where('slug', 'sponsor')->first();

        // 1. Computer Science Festival (Kepanitiaan — Mode Kas & Bendahara)
        if (! $adi->ownedGroups()->where('name', 'Computer Science Festival')->exists()) {
            $committee = $groupService->createGroup($adi, [
                'name' => 'Computer Science Festival',
                'description' => 'Pengelolaan kas kepanitiaan, persetujuan pengeluaran, dan reimbursement acara.',
                'type' => GroupType::Committee->value,
                'financial_mode' => FinancialMode::CashTreasury->value,
                'duration_type' => DurationType::Temporary->value,
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
                'budget_amount' => 8000000,
                'opening_balance' => 5000000,
                'cash_account_name' => 'Kas Utama',
                'privacy' => 'invite_only',
            ]);

            GroupMember::query()->create([
                'group_id' => $committee->id,
                'user_id' => $ghalib->id,
                'role' => GroupRole::Treasurer,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now()->subDays(13),
            ]);

            GroupMember::query()->create([
                'group_id' => $committee->id,
                'user_id' => $hadi->id,
                'role' => GroupRole::Member,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now()->subDays(13),
            ]);

            $cashAccount = $committee->cashAccounts()->first();

            $transactionService->createTransaction($committee, $ghalib, [
                'type' => TransactionType::Income->value,
                'title' => 'Dana Sponsorship Kegiatan',
                'amount' => 2500000,
                'category_id' => $catSponsor?->id,
                'cash_account_id' => $cashAccount?->id,
                'transaction_date' => now()->subDays(10)->toDateString(),
            ]);

            $transactionService->createTransaction($committee, $ghalib, [
                'type' => TransactionType::Expense->value,
                'title' => 'Konsumsi Rapat Panitia',
                'amount' => 650000,
                'category_id' => $catDining?->id,
                'funding_source' => FundingSource::GroupCash->value,
                'cash_account_id' => $cashAccount?->id,
                'split_method' => SplitMethod::None->value,
                'transaction_date' => now()->subDays(8)->toDateString(),
            ]);

            $paidReimb = $transactionService->createTransaction($committee, $hadi, [
                'type' => TransactionType::Expense->value,
                'title' => 'Cetak Spanduk & Backdrop',
                'amount' => 450000,
                'category_id' => $catShopping?->id,
                'funding_source' => FundingSource::PersonalMoney->value,
                'paid_by' => $hadi->id,
                'request_reimbursement' => true,
                'split_method' => SplitMethod::None->value,
                'transaction_date' => now()->subDays(6)->toDateString(),
            ]);
            $reimbursementService->approve($paidReimb->reimbursement, $ghalib);
            $reimbursementService->pay($paidReimb->reimbursement, $ghalib, $cashAccount->id, 'bank_transfer', 'Transfer selesai');

            // Disetujui, belum dicairkan (natural unpaid reimbursement state)
            $unpaidReimb = $transactionService->createTransaction($committee, $hadi, [
                'type' => TransactionType::Expense->value,
                'title' => 'Pembelian ID Card & Lanyard',
                'amount' => 320000,
                'category_id' => $catShopping?->id,
                'funding_source' => FundingSource::PersonalMoney->value,
                'paid_by' => $hadi->id,
                'request_reimbursement' => true,
                'split_method' => SplitMethod::None->value,
                'transaction_date' => now()->subDays(2)->toDateString(),
            ]);
            $reimbursementService->approve($unpaidReimb->reimbursement, $ghalib);
        }

        // 2. Momogi (Circle Pertemanan — Mode Fleksibel Hybrid)
        if (! $adi->ownedGroups()->where('name', 'Momogi')->exists()) {
            $circle = $groupService->createGroup($adi, [
                'name' => 'Momogi',
                'description' => 'Circle pertemanan dengan kas bersama dan split pengeluaran.',
                'type' => GroupType::Circle->value,
                'financial_mode' => FinancialMode::Hybrid->value,
                'duration_type' => DurationType::Ongoing->value,
                'start_date' => now()->subDays(10)->toDateString(),
                'budget_amount' => 100000000,
                'opening_balance' => 30000000,
                'cash_account_name' => 'Kas Utama',
                'privacy' => 'invite_only',
            ]);

            foreach ([$ghalib, $hadi] as $member) {
                GroupMember::query()->create([
                    'group_id' => $circle->id,
                    'user_id' => $member->id,
                    'role' => GroupRole::Member,
                    'status' => GroupMemberStatus::Active,
                    'joined_at' => now()->subDays(10),
                ]);
            }

            $dinnerTxn = $transactionService->createTransaction($circle, $adi, [
                'type' => TransactionType::Expense->value,
                'title' => 'Makan Bareng Circle',
                'amount' => 300000,
                'category_id' => $catFood?->id,
                'funding_source' => FundingSource::PersonalMoney->value,
                'paid_by' => $adi->id,
                'split_method' => SplitMethod::Equal->value,
                'splits' => [
                    ['user_id' => $adi->id],
                    ['user_id' => $ghalib->id],
                    ['user_id' => $hadi->id],
                ],
                'transaction_date' => now()->subDays(4)->toDateString(),
            ]);

            $ghalibSplit = $dinnerTxn->splits()->where('user_id', $ghalib->id)->first();
            if ($ghalibSplit !== null) {
                $splitService->recordSettlement($circle, $ghalibSplit, $ghalib, 100000, 'ewallet', now()->subDays(2)->toDateString(), 'Lunas');
            }
        }

        // 3. Beli Ferari (Split Bill — Mode Split Bill)
        if (! $adi->ownedGroups()->where('name', 'Beli Ferari')->exists()) {
            $splitGroup = $groupService->createGroup($adi, [
                'name' => 'Beli Ferari',
                'description' => 'Patungan split bill antaranggota.',
                'type' => GroupType::SplitBill->value,
                'financial_mode' => FinancialMode::SplitOnly->value,
                'duration_type' => DurationType::Ongoing->value,
                'start_date' => now()->subDays(3)->toDateString(),
                'privacy' => 'invite_only',
            ]);

            GroupMember::query()->create([
                'group_id' => $splitGroup->id,
                'user_id' => $hadi->id,
                'role' => GroupRole::Member,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now()->subDays(3),
            ]);

            $transactionService->createTransaction($splitGroup, $adi, [
                'type' => TransactionType::Expense->value,
                'title' => 'Patungan Transport & Tol',
                'amount' => 250000,
                'category_id' => $catTransport?->id,
                'funding_source' => FundingSource::PersonalMoney->value,
                'paid_by' => $adi->id,
                'split_method' => SplitMethod::Equal->value,
                'splits' => [
                    ['user_id' => $adi->id],
                    ['user_id' => $hadi->id],
                ],
                'transaction_date' => now()->subDay()->toDateString(),
            ]);
        }
    }
}
