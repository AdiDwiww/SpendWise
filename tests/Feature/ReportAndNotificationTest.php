<?php

namespace Tests\Feature;

use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_notifications_and_reports_csv_and_pdf_exports_work(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $group = app(GroupService::class)->createGroup($owner, [
            'name' => 'Grup Laporan',
            'type' => 'committee',
            'financial_mode' => 'hybrid',
            'opening_balance' => 3000000,
            'require_expense_approval' => true,
            'enable_cash_management' => true,
            'enable_reimbursement' => true,
        ]);

        GroupMember::query()->create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupRole::Member,
            'status' => 'active',
        ]);

        // Member submits expense -> owner gets database notification
        $this->actingAs($member)->post(route('groups.transactions.store', $group), [
            'type' => 'expense',
            'title' => 'Pembelian Proyektor',
            'amount' => 600000,
            'funding_source' => 'personal_money',
            'request_reimbursement' => 1,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertGreaterThan(0, $owner->fresh()->unreadNotifications()->count());

        $this->actingAs($owner)
            ->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'items']);

        $this->actingAs($owner)
            ->get(route('groups.reports.index', $group))
            ->assertOk()
            ->assertSee('Grafik Pengeluaran per Bulan');

        $csvResponse = $this->actingAs($owner)->get(route('groups.reports.csv', $group));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));

        $pdfResponse = $this->actingAs($owner)->get(route('groups.reports.pdf', $group));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }

    public function test_demo_seeder_populates_data_and_all_primary_pages_render_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $adi = User::query()->where('email', 'adikhacili@gmail.com')->firstOrFail();
        $committee = Group::query()->where('name', 'Computer Science Festival')->firstOrFail();
        $circle = Group::query()->where('name', 'Momogi')->firstOrFail();
        $splitGroup = Group::query()->where('name', 'Beli Ferari')->firstOrFail();

        $this->actingAs($adi)->get(route('dashboard'))->assertOk();
        $this->actingAs($adi)->get(route('groups.index'))->assertOk();
        $this->actingAs($adi)->get(route('groups.create'))->assertOk();
        $this->actingAs($adi)->get(route('groups.join.create'))->assertOk();
        $this->actingAs($adi)->get(route('notifications.index'))->assertOk();
        $this->actingAs($adi)->get(route('profile.edit'))->assertOk();

        $this->actingAs($adi)->get(route('groups.show', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.transactions.index', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.transactions.create', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.reimbursements.index', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.cash.index', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.members.index', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.reports.index', $committee))->assertOk();
        $this->actingAs($adi)->get(route('groups.settings.edit', $committee))->assertOk();

        $this->actingAs($adi)->get(route('groups.splits.index', $circle))->assertOk();
        $this->actingAs($adi)->get(route('groups.splits.index', $splitGroup))->assertOk();
    }
}
