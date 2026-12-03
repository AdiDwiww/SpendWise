<?php

namespace App\Services;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupRole;
use App\Enums\GroupType;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\GroupSetting;
use App\Models\User;
use App\Notifications\MemberJoinedNotification;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroupService
{
    public function __construct(
        private LedgerService $ledgerService,
        private ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGroup(User $owner, array $data, ?UploadedFile $photo = null): Group
    {
        return DB::transaction(function () use ($owner, $data, $photo): Group {
            $type = ($data['type'] ?? null) instanceof GroupType
                ? $data['type']
                : GroupType::from((string) ($data['type'] ?? GroupType::SplitBill->value));

            $financialMode = ($data['financial_mode'] ?? null) instanceof FinancialMode
                ? $data['financial_mode']
                : FinancialMode::from((string) ($data['financial_mode'] ?? FinancialMode::Hybrid->value));

            $durationType = ($data['duration_type'] ?? null) instanceof DurationType
                ? $data['duration_type']
                : DurationType::from((string) ($data['duration_type'] ?? DurationType::Ongoing->value));

            $photoPath = $photo?->store('group-photos', 'public');

            $group = Group::query()->create([
                'owner_id' => $owner->id,
                'name' => $data['name'],
                'slug' => $this->generateUniqueSlug((string) $data['name']),
                'description' => $data['description'] ?? null,
                'photo_path' => $photoPath,
                'type' => $type,
                'financial_mode' => $financialMode,
                'duration_type' => $durationType,
                'currency' => $data['currency'] ?? 'IDR',
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'end_date' => $durationType === DurationType::Temporary ? ($data['end_date'] ?? null) : null,
                'budget_amount' => isset($data['budget_amount']) && $data['budget_amount'] !== '' ? $data['budget_amount'] : null,
                'privacy' => $data['privacy'] ?? 'invite_only',
                'invite_code' => $this->generateUniqueInviteCode(),
            ]);

            GroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $owner->id,
                'role' => GroupRole::Owner,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now(),
            ]);

            $defaults = $financialMode->defaultSettings();

            GroupSetting::query()->create([
                'group_id' => $group->id,
                'allow_member_create_expense' => (bool) ($data['allow_member_create_expense'] ?? $defaults['allow_member_create_expense']),
                'require_expense_approval' => (bool) ($data['require_expense_approval'] ?? $defaults['require_expense_approval']),
                'allow_member_invite' => (bool) ($data['allow_member_invite'] ?? $defaults['allow_member_invite']),
                'enable_split_bill' => (bool) ($data['enable_split_bill'] ?? $defaults['enable_split_bill']),
                'enable_reimbursement' => (bool) ($data['enable_reimbursement'] ?? $defaults['enable_reimbursement']),
                'enable_cash_management' => (bool) ($data['enable_cash_management'] ?? $defaults['enable_cash_management']),
                'allow_negative_cash' => (bool) ($data['allow_negative_cash'] ?? $defaults['allow_negative_cash']),
                'default_split_method' => $data['default_split_method'] ?? $defaults['default_split_method'],
                'allowed_funding_sources' => $defaults['allowed_funding_sources'],
            ]);

            $group->load('settings');

            if ($group->settings->enable_cash_management) {
                $openingBalance = (float) ($data['opening_balance'] ?? 0);
                $cashName = (string) ($data['cash_account_name'] ?? 'Kas Utama');

                $this->ledgerService->createCashAccount(
                    group: $group,
                    actor: $owner,
                    name: $cashName,
                    accountType: 'cash',
                    openingBalance: $openingBalance,
                    isDefault: true,
                );
            }

            $this->activityLogger->log(
                group: $group,
                actor: $owner,
                action: 'group.created',
                description: "Membuat grup {$group->name} ({$type->label()})",
                subject: $group,
            );

            return $group->fresh(['settings', 'cashAccounts', 'users']) ?? $group;
        });
    }

    public function joinByInviteCode(User $user, string $inviteCode): Group
    {
        return DB::transaction(function () use ($user, $inviteCode): Group {
            $normalizedCode = strtoupper(trim($inviteCode));
            $group = Group::query()->where('invite_code', $normalizedCode)->first();

            if ($group === null) {
                throw new DomainException('Kode undangan tidak ditemukan.');
            }

            if ($group->isArchived()) {
                throw new DomainException('Grup sudah diarsipkan dan tidak menerima anggota baru.');
            }

            if ($group->invite_expires_at !== null && $group->invite_expires_at->isPast()) {
                throw new DomainException('Kode undangan grup ini sudah kedaluwarsa.');
            }

            return $this->addOrReactivateMember($group, $user, GroupRole::Member);
        });
    }

    public function acceptInvitationToken(User $user, string $token): Group
    {
        return DB::transaction(function () use ($user, $token): Group {
            $invitation = GroupInvitation::query()
                ->with('group')
                ->where('token', trim($token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null || ! $invitation->isUsable()) {
                throw new DomainException('Undangan tidak valid atau sudah kedaluwarsa.');
            }

            if ($invitation->email !== null && strcasecmp($invitation->email, $user->email) !== 0) {
                throw new DomainException('Undangan ini ditujukan untuk alamat email yang berbeda.');
            }

            if ($invitation->group->isArchived()) {
                throw new DomainException('Grup sudah diarsipkan.');
            }

            $group = $this->addOrReactivateMember($invitation->group, $user, $invitation->role);

            $invitation->update([
                'status' => 'accepted',
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ]);

            return $group;
        });
    }

    private function addOrReactivateMember(Group $group, User $user, GroupRole $role): Group
    {
        $existing = GroupMember::query()
            ->where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            if ($existing->status === GroupMemberStatus::Active) {
                throw new DomainException('Anda sudah menjadi anggota aktif di grup ini.');
            }

            $existing->update([
                'role' => $role,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now(),
                'left_at' => null,
            ]);
        } else {
            GroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => $role,
                'status' => GroupMemberStatus::Active,
                'joined_at' => now(),
            ]);
        }

        $this->activityLogger->log(
            group: $group,
            actor: $user,
            action: 'member.joined',
            description: "{$user->name} bergabung ke grup",
            subject: $user,
        );

        $managers = $group->users()
            ->wherePivotIn('role', [GroupRole::Owner->value, GroupRole::Treasurer->value])
            ->where('users.id', '!=', $user->id)
            ->get();

        foreach ($managers as $manager) {
            $manager->notify(new MemberJoinedNotification($group, $user));
        }

        return $group;
    }

    public function generateUniqueInviteCode(): string
    {
        do {
            $code = 'SW-'.strtoupper(Str::random(6));
        } while (Group::withTrashed()->where('invite_code', $code)->exists());

        return $code;
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'grup-spendwise';

        do {
            $slug = $base.'-'.strtolower(Str::random(5));
        } while (Group::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
