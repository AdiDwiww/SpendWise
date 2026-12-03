<?php

namespace Tests\Feature;

use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GroupManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    public function test_user_can_create_committee_group_with_opening_balance(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->post('/groups', [
            'name' => 'Kepanitiaan Seminar Nasional',
            'description' => 'Dana acara kampus',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'duration_type' => 'temporary',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-30',
            'budget_amount' => 10000000,
            'opening_balance' => 5000000,
            'cash_account_name' => 'Kas Panitia',
            'privacy' => 'invite_only',
            'enable_cash_management' => 1,
            'enable_reimbursement' => 1,
            'require_expense_approval' => 1,
        ]);

        $group = Group::query()->where('name', 'Kepanitiaan Seminar Nasional')->firstOrFail();
        $response->assertRedirect(route('groups.show', $group));

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $owner->id,
            'role' => GroupRole::Owner->value,
        ]);

        $this->assertDatabaseHas('cash_accounts', [
            'group_id' => $group->id,
            'name' => 'Kas Panitia',
            'current_balance' => '5000000.00',
        ]);

        $this->assertDatabaseHas('cash_movements', [
            'group_id' => $group->id,
            'movement_type' => 'opening_balance',
            'amount' => '5000000.00',
            'balance_after' => '5000000.00',
        ]);
    }

    public function test_user_can_join_group_using_invite_code(): void
    {
        $owner = User::factory()->create();
        $joiner = User::factory()->create();

        $this->actingAs($owner)->post('/groups', [
            'name' => 'Grup Liburan',
            'type' => 'trip',
            'financial_mode' => 'hybrid',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
            'privacy' => 'invite_only',
        ]);

        $group = Group::query()->firstOrFail();

        $this->actingAs($joiner)
            ->post('/groups/join', ['invite_code' => $group->invite_code])
            ->assertRedirect(route('groups.show', $group));

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $joiner->id,
            'role' => GroupRole::Member->value,
        ]);
    }

    public function test_treasurer_role_is_scoped_per_group_and_archive_blocks_mutations(): void
    {
        $owner = User::factory()->create();
        $siti = User::factory()->create();

        $this->actingAs($owner)->post('/groups', [
            'name' => 'Grup A',
            'type' => 'committee',
            'financial_mode' => 'cash_treasury',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
            'privacy' => 'invite_only',
            'enable_cash_management' => 1,
        ]);

        $this->actingAs($owner)->post('/groups', [
            'name' => 'Grup B',
            'type' => 'split_bill',
            'financial_mode' => 'split_only',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
            'privacy' => 'invite_only',
        ]);

        $groupA = Group::query()->where('name', 'Grup A')->firstOrFail();
        $groupB = Group::query()->where('name', 'Grup B')->firstOrFail();

        $memberA = GroupMember::query()->create([
            'group_id' => $groupA->id,
            'user_id' => $siti->id,
            'role' => GroupRole::Member,
            'status' => 'active',
        ]);

        GroupMember::query()->create([
            'group_id' => $groupB->id,
            'user_id' => $siti->id,
            'role' => GroupRole::Member,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->patch(route('groups.members.role', [$groupA, $memberA]), ['role' => GroupRole::Treasurer->value])
            ->assertRedirect();

        $this->assertEquals(GroupRole::Treasurer, $siti->roleInGroup($groupA));
        $this->assertEquals(GroupRole::Member, $siti->roleInGroup($groupB));

        // Archive Group A -> creating transaction should be blocked
        $this->actingAs($owner)->post(route('groups.archive', $groupA));
        $this->assertNotNull($groupA->fresh()->archived_at);

        $this->actingAs($owner)
            ->post(route('groups.transactions.store', $groupA), [
                'type' => 'expense',
                'title' => 'Harusnya Ditolak',
                'amount' => 50000,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('transactions', ['title' => 'Harusnya Ditolak']);

        // Group A has 0 transactions -> can be deleted; Group B also empty -> can be deleted
        $this->actingAs($owner)->delete(route('groups.destroy', $groupA))->assertRedirect('/groups');
    }

    public function test_owner_can_upload_view_and_remove_group_photo(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/groups', [
            'name' => 'Grup Foto',
            'type' => 'trip',
            'financial_mode' => 'hybrid',
            'duration_type' => 'ongoing',
            'start_date' => now()->toDateString(),
            'privacy' => 'invite_only',
        ]);

        $group = Group::query()->where('name', 'Grup Foto')->firstOrFail();

        $this->actingAs($owner)
            ->put(route('groups.update', $group), [
                'name' => 'Grup Foto Baru',
                'type' => 'trip',
                'duration_type' => 'ongoing',
                'start_date' => now()->toDateString(),
                'privacy' => 'invite_only',
                'photo' => UploadedFile::fake()->create('cover.png', 100, 'image/png'),
            ])
            ->assertRedirect();

        $group->refresh();
        $this->assertNotNull($group->photo_path);
        Storage::disk('public')->assertExists($group->photo_path);

        // Group photo URL must bind via slug and return HTTP 200
        $this->actingAs($owner)->get($group->photoUrl())->assertOk();

        $oldPath = $group->photo_path;

        $this->actingAs($owner)
            ->put(route('groups.update', $group), [
                'name' => 'Grup Foto Baru',
                'type' => 'trip',
                'duration_type' => 'ongoing',
                'start_date' => now()->toDateString(),
                'privacy' => 'invite_only',
                'remove_photo' => 1,
            ])
            ->assertRedirect();

        $group->refresh();
        $this->assertNull($group->photo_path);
        Storage::disk('public')->assertMissing($oldPath);
    }
}
