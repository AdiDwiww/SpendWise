<?php

namespace Tests\Feature;

use App\Enums\SplitMethod;
use App\Enums\SplitStatus;
use App\Models\GroupMember;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GroupService;
use App\Services\SplitCalculationService;
use Database\Seeders\CategorySeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SplitBillTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_equal_split_handles_remainder_deterministically(): void
    {
        $service = app(SplitCalculationService::class);
        $splits = $service->calculate(100000, SplitMethod::Equal, [
            ['user_id' => 1],
            ['user_id' => 2],
            ['user_id' => 3],
        ]);

        $this->assertCount(3, $splits);
        $this->assertSame('33333.34', $splits[0]['amount']);
        $this->assertSame('33333.33', $splits[1]['amount']);
        $this->assertSame('33333.33', $splits[2]['amount']);
    }

    public function test_custom_and_percentage_split_reject_mismatched_totals(): void
    {
        $service = app(SplitCalculationService::class);

        $this->expectException(DomainException::class);
        $service->calculate(300000, SplitMethod::Custom, [
            ['user_id' => 1, 'value' => 100000],
            ['user_id' => 2, 'value' => 150000],
        ]);
    }

    public function test_percentage_split_rejects_non_100_percent(): void
    {
        $service = app(SplitCalculationService::class);

        $this->expectException(DomainException::class);
        $service->calculate(300000, SplitMethod::Percentage, [
            ['user_id' => 1, 'value' => 50],
            ['user_id' => 2, 'value' => 40],
        ]);
    }

    public function test_equal_split_bill_and_settlement_workflow(): void
    {
        $adi = User::factory()->create(['name' => 'Adi']);
        $budi = User::factory()->create(['name' => 'Budi']);
        $citra = User::factory()->create(['name' => 'Citra']);

        $group = app(GroupService::class)->createGroup($adi, [
            'name' => 'Makan Malam',
            'type' => 'split_bill',
            'financial_mode' => 'split_only',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
        ]);

        foreach ([$budi, $citra] as $u) {
            GroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $u->id,
                'role' => 'member',
                'status' => 'active',
            ]);
        }

        // Adi pays Rp 300.000 equal split among 3 members via dedicated split intent
        $this->actingAs($adi)
            ->get(route('groups.transactions.create', ['group' => $group, 'intent' => 'split']))
            ->assertOk()
            ->assertSee('Mode Split Bill')
            ->assertSee('Detail Tagihan Split Bill');

        $this->actingAs($adi)->post(route('groups.transactions.store', $group), [
            'intent' => 'split',
            'type' => 'expense',
            'title' => 'Seafood Bersama',
            'amount' => 300000,
            'funding_source' => 'personal_money',
            'paid_by' => $adi->id,
            'split_method' => 'equal',
            'transaction_date' => now()->toDateString(),
            'split_participants' => [
                $adi->id => ['user_id' => $adi->id, 'selected' => 1],
                $budi->id => ['user_id' => $budi->id, 'selected' => 1],
                $citra->id => ['user_id' => $citra->id, 'selected' => 1],
            ],
        ])->assertRedirect(route('groups.splits.index', $group));

        $txn = Transaction::query()->where('title', 'Seafood Bersama')->firstOrFail();

        $this->assertDatabaseHas('transaction_splits', [
            'transaction_id' => $txn->id,
            'user_id' => $adi->id,
            'amount' => '100000.00',
            'status' => SplitStatus::SettledSelf->value,
        ]);

        $budiSplit = $txn->splits()->where('user_id', $budi->id)->firstOrFail();
        $this->assertSame('100000.00', $budiSplit->amount);
        $this->assertEquals($adi->id, $budiSplit->owed_to_user_id);

        // Budi settles Rp 100.000
        $this->actingAs($budi)->post(route('groups.splits.settle', [$group, $budiSplit]), [
            'amount' => 100000,
            'payment_method' => 'ewallet',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $budiSplit->refresh();
        $this->assertEquals(SplitStatus::Paid, $budiSplit->status);
        $this->assertSame('100000.00', $budiSplit->paid_amount);

        // Check net summary: Adi still owed Rp 100.000 by Citra
        $summary = app(SplitCalculationService::class)->getGroupSplitSummary($group);
        $this->assertCount(1, $summary['debts']);
        $this->assertEquals($citra->id, $summary['debts'][0]['from_user']->id);
        $this->assertEquals($adi->id, $summary['debts'][0]['to_user']->id);
        $this->assertEquals(100000.0, $summary['debts'][0]['amount']);
    }

    public function test_share_based_split_allocates_exact_total(): void
    {
        $service = app(SplitCalculationService::class);
        $splits = $service->calculate(450000, SplitMethod::Shares, [
            ['user_id' => 1, 'value' => 2],
            ['user_id' => 2, 'value' => 1],
            ['user_id' => 3, 'value' => 1],
        ]);

        $this->assertSame('225000.00', $splits[0]['amount']);
        $this->assertSame('112500.00', $splits[1]['amount']);
        $this->assertSame('112500.00', $splits[2]['amount']);
    }

    public function test_user_can_split_their_own_existing_unsplit_transaction_and_not_others(): void
    {
        $adi = User::factory()->create(['name' => 'Adi']);
        $budi = User::factory()->create(['name' => 'Budi']);
        $citra = User::factory()->create(['name' => 'Citra']);

        $group = app(GroupService::class)->createGroup($adi, [
            'name' => 'Trip Bersama',
            'type' => 'trip',
            'financial_mode' => 'hybrid',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
        ]);

        foreach ([$budi, $citra] as $u) {
            GroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $u->id,
                'role' => 'member',
                'status' => 'active',
            ]);
        }

        // Adi creates unsplit expense
        $this->actingAs($adi)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Bensin Mobil',
            'amount' => 150000,
            'funding_source' => 'personal_money',
            'paid_by' => $adi->id,
            'split_method' => 'none',
            'transaction_date' => now()->toDateString(),
        ]);

        // Budi creates unsplit expense
        $this->actingAs($budi)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Beli Snack Milik Budi',
            'amount' => 60000,
            'funding_source' => 'personal_money',
            'paid_by' => $budi->id,
            'split_method' => 'none',
            'transaction_date' => now()->toDateString(),
        ]);

        $adiTxn = Transaction::query()->where('title', 'Beli Bensin Mobil')->firstOrFail();
        $budiTxn = Transaction::query()->where('title', 'Beli Snack Milik Budi')->firstOrFail();

        // Adi opens ?intent=split -> sees his own unsplit transaction, not Budi's
        $this->actingAs($adi)
            ->get(route('groups.transactions.create', ['group' => $group, 'intent' => 'split']))
            ->assertOk()
            ->assertSee('Beli Bensin Mobil')
            ->assertDontSee('Beli Snack Milik Budi');

        // Adi splits his own transaction equally among 3 members
        $this->actingAs($adi)
            ->post(route('groups.splits.from-transaction', $group), [
                'transaction_id' => $adiTxn->id,
                'split_method' => 'equal',
                'split_participants' => [
                    $adi->id => ['user_id' => $adi->id, 'selected' => 1],
                    $budi->id => ['user_id' => $budi->id, 'selected' => 1],
                    $citra->id => ['user_id' => $citra->id, 'selected' => 1],
                ],
            ])
            ->assertRedirect(route('groups.splits.index', $group));

        $this->assertEquals(SplitMethod::Equal, $adiTxn->fresh()->split_method);
        $this->assertDatabaseHas('transaction_splits', [
            'transaction_id' => $adiTxn->id,
            'user_id' => $budi->id,
            'amount' => '50000.00',
            'owed_to_user_id' => $adi->id,
        ]);

        // Adi cannot split Budi's transaction
        $this->actingAs($adi)
            ->post(route('groups.splits.from-transaction', $group), [
                'transaction_id' => $budiTxn->id,
                'split_method' => 'equal',
                'split_participants' => [
                    $adi->id => ['user_id' => $adi->id, 'selected' => 1],
                    $budi->id => ['user_id' => $budi->id, 'selected' => 1],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertEquals(SplitMethod::None, $budiTxn->fresh()->split_method);
    }
}
