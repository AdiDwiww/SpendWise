<?php

namespace App\Models;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupRole;
use App\Enums\GroupType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'owner_id',
    'name',
    'slug',
    'description',
    'photo_path',
    'type',
    'financial_mode',
    'duration_type',
    'currency',
    'start_date',
    'end_date',
    'budget_amount',
    'privacy',
    'invite_code',
    'invite_expires_at',
    'archived_at',
])]
class Group extends Model
{
    use HasFactory, SoftDeletes;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GroupType::class,
            'financial_mode' => FinancialMode::class,
            'duration_type' => DurationType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'budget_amount' => 'decimal:2',
            'invite_expires_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<GroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    /** @return HasMany<GroupMember, $this> */
    public function activeMembers(): HasMany
    {
        return $this->hasMany(GroupMember::class)
            ->where('status', GroupMemberStatus::Active->value);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'left_at'])
            ->wherePivot('status', GroupMemberStatus::Active->value)
            ->withTimestamps();
    }

    /** @return HasOne<GroupSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(GroupSetting::class);
    }

    /** @return HasMany<GroupInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(GroupInvitation::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /** @return HasMany<CashAccount, $this> */
    public function cashAccounts(): HasMany
    {
        return $this->hasMany(CashAccount::class);
    }

    /** @return HasOne<CashAccount, $this> */
    public function defaultCashAccount(): HasOne
    {
        return $this->hasOne(CashAccount::class)->where('is_default', true);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return HasMany<Reimbursement, $this> */
    public function reimbursements(): HasMany
    {
        return $this->hasMany(Reimbursement::class);
    }

    /** @return HasMany<CashMovement, $this> */
    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function memberRole(User $user): ?GroupRole
    {
        return $user->roleInGroup($this);
    }

    public function totalCashBalance(): float
    {
        return (float) $this->cashAccounts()->where('is_active', true)->sum('current_balance');
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return route('media.group-photo', ['group' => $this, 'v' => $this->updated_at?->timestamp]);
    }
}
