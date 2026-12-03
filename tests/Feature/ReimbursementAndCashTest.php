<?php

namespace Tests\Feature;

use App\Enums\GroupRole;
use App\Enums\ReimbursementApprovalStatus;
use App\Enums\ReimbursementPayoutStatus;
use App\Enums\TransactionStatus;
use App\Models\CashAccount;
use App\Models\GroupMember;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GroupService;
use App\Services\ReimbursementService;
use App\Services\ReportService;
use Database\Seeders\CategorySeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReimbursementAndCashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_pending_expense_does_not_deduct_cash_until_approved(): void
    {
        $owner = User::factory()->create();
        $treasurer = User::factory()->create();
        $member = User::factory()->create();

        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Panitia BEM',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 5000000,
            'require_expense_approval' => true,
            'enable_cash_management' => true,
            'enable_reimbursement' => true,
        ]);

        GroupMember::query()->create(['group_id' => $group->id, 'user_id' => $treasurer->id, 'role' => GroupRole::Treasurer, 'status' => 'active']);
        GroupMember::query()->create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => GroupRole::Member, 'status' => 'active']);

        $cashAccount = $group->cashAccounts()->firstOrFail();

        // Member submits group_cash expense -> starts Pending
        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Konsumsi',
            'amount' => 500000,
            'funding_source' => 'group_cash',
            'cash_account_id' => $cashAccount->id,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect();

        $txn = Transaction::query()->where('title', 'Beli Konsumsi')->firstOrFail();
        $this->assertEquals(TransactionStatus::Pending, $txn->status);
        $this->assertSame('5000000.00', $cashAccount->fresh()->current_balance);

        // Treasurer approves -> balance decreases to Rp 4.500.000
        $this->actingAs($treasurer)
            ->post(route('groups.transactions.approve', [$group, $txn]))
            ->assertRedirect();

        $this->assertEquals(TransactionStatus::Paid, $txn->fresh()->status);
        $this->assertSame('4500000.00', $cashAccount->fresh()->current_balance);
    }

    public function test_reimbursement_approval_and_payout_are_separate_and_prevent_double_payment(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $treasurer = User::factory()->create();
        $member = User::factory()->create();

        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Panitia Kampus',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 5000000,
            'enable_cash_management' => true,
            'enable_reimbursement' => true,
        ]);

        GroupMember::query()->create(['group_id' => $group->id, 'user_id' => $treasurer->id, 'role' => GroupRole::Treasurer, 'status' => 'active']);
        GroupMember::query()->create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => GroupRole::Member, 'status' => 'active']);

        $cashAccount = $group->cashAccounts()->firstOrFail();

        // 1. Member opens dedicated reimbursement intent page and submits request with receipt
        $this->actingAs($member)
            ->get(route('groups.transactions.create', ['group' => $group, 'intent' => 'reimbursement']))
            ->assertOk()
            ->assertSee('Mode Pengajuan Reimbursement')
            ->assertSee('Detail Pengajuan Reimbursement');

        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Perlengkapan Dekorasi',
            'amount' => 750000,
            'funding_source' => 'personal_money',
            'paid_by' => $member->id,
            'request_reimbursement' => 1,
            'transaction_date' => now()->toDateString(),
            'attachments' => [UploadedFile::fake()->create('struk.pdf', 120, 'application/pdf')],
        ])->assertRedirect(route('groups.reimbursements.index', $group));

        $reimbursement = Reimbursement::query()->firstOrFail();
        $this->assertDatabaseHas('attachments', [
            'group_id' => $group->id,
            'attachable_id' => $reimbursement->transaction_id,
            'original_name' => 'struk.pdf',
        ]);
        $this->assertEquals(ReimbursementApprovalStatus::Pending, $reimbursement->approval_status);
        $this->assertEquals(ReimbursementPayoutStatus::Unpaid, $reimbursement->payout_status);
        $this->assertSame('5000000.00', $cashAccount->fresh()->current_balance);

        // 2. Treasurer approves reimbursement -> approval_status = Approved, payout_status STILL Unpaid, cash STILL 5.000.000!
        $this->actingAs($treasurer)
            ->post(route('groups.reimbursements.approve', [$group, $reimbursement]))
            ->assertRedirect();

        $reimbursement->refresh();
        $this->assertEquals(ReimbursementApprovalStatus::Approved, $reimbursement->approval_status);
        $this->assertEquals(ReimbursementPayoutStatus::Unpaid, $reimbursement->payout_status);
        $this->assertSame('5000000.00', $cashAccount->fresh()->current_balance);

        // 3. Treasurer pays reimbursement -> cash becomes 4.250.000, transaction becomes Reimbursed
        $this->actingAs($treasurer)
            ->post(route('groups.reimbursements.pay', [$group, $reimbursement]), [
                'cash_account_id' => $cashAccount->id,
                'payout_method' => 'bank_transfer',
                'payout_notes' => 'Transfer Mandiri',
            ])->assertRedirect();

        $reimbursement->refresh();
        $this->assertEquals(ReimbursementPayoutStatus::Paid, $reimbursement->payout_status);
        $this->assertEquals(TransactionStatus::Reimbursed, $reimbursement->transaction->status);
        $this->assertSame('4250000.00', $cashAccount->fresh()->current_balance);

        // 4. Attempting a second payout MUST throw DomainException & never deduct twice
        $this->expectException(DomainException::class);
        app(ReimbursementService::class)->pay($reimbursement, $treasurer, $cashAccount->id, 'cash');
    }

    public function test_report_does_not_double_count_paid_reimbursement_and_reversal_restores_cash(): void
    {
        $owner = User::factory()->create();
        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Kas Organisasi',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 2000000,
            'enable_cash_management' => true,
            'enable_reimbursement' => true,
        ]);

        $cashAccount = CashAccount::query()->where('group_id', $group->id)->firstOrFail();

        // Direct cash expense Rp 500.000
        $this->actingAs($owner)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Kertas & Tinta',
            'amount' => 500000,
            'funding_source' => 'group_cash',
            'cash_account_id' => $cashAccount->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertSame('1500000.00', $cashAccount->fresh()->current_balance);

        // Also submit + approve + pay reimbursement Rp 300.000
        $this->actingAs($owner)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Kabel HDMI',
            'amount' => 300000,
            'funding_source' => 'personal_money',
            'request_reimbursement' => 1,
            'transaction_date' => now()->toDateString(),
        ]);

        $reimbursement = Reimbursement::query()->firstOrFail();
        app(ReimbursementService::class)->approve($reimbursement, $owner);
        app(ReimbursementService::class)->pay($reimbursement, $owner, $cashAccount->id, 'cash');

        // Cash = 2.000.000 - 500.000 - 300.000 = 1.200.000
        $this->assertSame('1200000.00', $cashAccount->fresh()->current_balance);

        // Total expenses MUST be 800.000 (NOT 1.100.000!)
        $report = app(ReportService::class)->getGroupReportData($group);
        $this->assertEquals(800000.0, $report['totalExpense']);

        // Reverse the Rp 500.000 cash expense -> cash restored to 1.700.000
        $cashExpense = Transaction::query()->where('title', 'Beli Kertas & Tinta')->firstOrFail();
        $this->actingAs($owner)->post(route('groups.transactions.reverse', [$group, $cashExpense]), [
            'reason' => 'Salah input transaksi duplikat',
        ])->assertRedirect();

        $this->assertEquals(TransactionStatus::Cancelled, $cashExpense->fresh()->status);
        $this->assertSame('1700000.00', $cashAccount->fresh()->current_balance);
    }

    public function test_overdraft_is_blocked_when_allow_negative_cash_is_false(): void
    {
        $owner = User::factory()->create();
        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Kas Ketat',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 100000,
            'enable_cash_management' => true,
            'allow_negative_cash' => false,
        ]);

        $cashAccount = CashAccount::query()->where('group_id', $group->id)->firstOrFail();

        $this->actingAs($owner)
            ->post(route('groups.transactions.store', $group), [
                'type' => 'expense',
                'title' => 'Melebihi Saldo',
                'amount' => 250000,
                'funding_source' => 'group_cash',
                'cash_account_id' => $cashAccount->id,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame('100000.00', $cashAccount->fresh()->current_balance);
        $this->assertDatabaseMissing('transactions', ['title' => 'Melebihi Saldo']);
    }

    public function test_member_can_convert_own_personal_expense_to_reimbursement_and_blocks_group_cash_or_others(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Kepanitiaan Flex',
            'type' => 'committee',
            'financial_mode' => 'hybrid',
            'opening_balance' => 3000000,
            'enable_cash_management' => true,
            'enable_reimbursement' => true,
        ]);

        GroupMember::query()->create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => GroupRole::Member, 'status' => 'active']);
        $cashAccount = $group->cashAccounts()->firstOrFail();

        // Member logs personal expense WITHOUT reimbursement initially
        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Kabel Mic Pribadi',
            'amount' => 200000,
            'funding_source' => 'personal_money',
            'paid_by' => $member->id,
            'request_reimbursement' => 0,
            'transaction_date' => now()->toDateString(),
        ]);

        // Member logs group_cash expense
        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Kertas Pakai Kas',
            'amount' => 100000,
            'funding_source' => 'group_cash',
            'cash_account_id' => $cashAccount->id,
            'transaction_date' => now()->toDateString(),
        ]);

        // Owner logs personal expense
        $this->actingAs($owner)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Lampu Milik Owner',
            'amount' => 300000,
            'funding_source' => 'personal_money',
            'paid_by' => $owner->id,
            'request_reimbursement' => 0,
            'transaction_date' => now()->toDateString(),
        ]);

        $memberPersonalTxn = Transaction::query()->where('title', 'Beli Kabel Mic Pribadi')->firstOrFail();
        $memberCashTxn = Transaction::query()->where('title', 'Beli Kertas Pakai Kas')->firstOrFail();
        $ownerPersonalTxn = Transaction::query()->where('title', 'Beli Lampu Milik Owner')->firstOrFail();

        // Member visits ?intent=reimbursement -> sees only their personal expense
        $this->actingAs($member)
            ->get(route('groups.transactions.create', ['group' => $group, 'intent' => 'reimbursement']))
            ->assertOk()
            ->assertSee('Beli Kabel Mic Pribadi')
            ->assertDontSee('Beli Kertas Pakai Kas')
            ->assertDontSee('Beli Lampu Milik Owner');

        // Member converts their personal expense into reimbursement
        $this->actingAs($member)
            ->post(route('groups.reimbursements.from-transaction', $group), [
                'transaction_id' => $memberPersonalTxn->id,
                'notes' => 'Transfer ke BCA 12345',
            ])
            ->assertRedirect(route('groups.reimbursements.index', $group));

        $this->assertEquals(TransactionStatus::Pending, $memberPersonalTxn->fresh()->status);
        $this->assertDatabaseHas('reimbursements', [
            'transaction_id' => $memberPersonalTxn->id,
            'requested_by' => $member->id,
            'amount' => '200000.00',
            'approval_status' => ReimbursementApprovalStatus::Pending->value,
        ]);

        // Cannot convert group_cash expense or owner's expense
        $this->actingAs($member)
            ->post(route('groups.reimbursements.from-transaction', $group), ['transaction_id' => $memberCashTxn->id])
            ->assertSessionHas('error');

        $this->actingAs($member)
            ->post(route('groups.reimbursements.from-transaction', $group), ['transaction_id' => $ownerPersonalTxn->id])
            ->assertSessionHas('error');
    }
}
