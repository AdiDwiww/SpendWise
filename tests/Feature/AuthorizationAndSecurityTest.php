<?php

namespace Tests\Feature;

use App\Enums\GroupRole;
use App\Models\GroupMember;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_non_member_cannot_access_group_pages_or_cross_group_transactions(): void
    {
        $ownerA = User::factory()->create();
        $outsider = User::factory()->create();

        $groupService = app(GroupService::class);
        $groupA = $groupService->createGroup($ownerA, [
            'name' => 'Grup Rahasia A',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 1000000,
            'enable_cash_management' => true,
        ]);

        $groupB = $groupService->createGroup($outsider, [
            'name' => 'Grup B',
            'type' => 'split_bill',
            'financial_mode' => 'split_only',
        ]);

        $this->actingAs($ownerA)->post(route('groups.transactions.store', $groupA), [
            'type' => 'expense',
            'title' => 'Pengeluaran A',
            'amount' => 100000,
            'funding_source' => 'group_cash',
            'transaction_date' => now()->toDateString(),
        ]);

        $txnA = Transaction::query()->where('group_id', $groupA->id)->firstOrFail();

        $this->actingAs($outsider)->get(route('groups.show', $groupA))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.cash.index', $groupA))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.reports.index', $groupA))->assertForbidden();

        // Cross-group route binding tampering (groupB + txnA) -> 404
        $this->actingAs($outsider)->get(route('groups.transactions.show', [$groupB, $txnA]))->assertNotFound();
    }

    public function test_regular_member_cannot_approve_expenses_or_record_cash_inflows(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Kepanitiaan Ketat',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'opening_balance' => 1000000,
            'require_expense_approval' => true,
            'enable_cash_management' => true,
        ]);

        GroupMember::query()->create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupRole::Member,
            'status' => 'active',
        ]);

        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Pending Expense',
            'amount' => 50000,
            'funding_source' => 'group_cash',
            'transaction_date' => now()->toDateString(),
        ]);

        $pendingTxn = Transaction::query()->where('title', 'Pending Expense')->firstOrFail();

        // Member tries to self-approve -> 403
        $this->actingAs($member)
            ->post(route('groups.transactions.approve', [$group, $pendingTxn]))
            ->assertForbidden();

        // Member tries to create income -> rejected cleanly
        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'income',
            'title' => 'Pemasukan Ilegal',
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseMissing('transactions', ['title' => 'Pemasukan Ilegal']);
    }
}
