<?php

namespace App\Models;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'avatar_path', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasMany<Group, $this> */
    public function ownedGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'owner_id');
    }

    /** @return HasMany<GroupMember, $this> */
    public function groupMemberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'left_at'])
            ->wherePivot('status', GroupMemberStatus::Active->value)
            ->withTimestamps();
    }

    /** @return HasMany<Transaction, $this> */
    public function createdTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by');
    }

    /** @return HasMany<Transaction, $this> */
    public function paidTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'paid_by');
    }

    /** @return HasMany<TransactionSplit, $this> */
    public function transactionSplits(): HasMany
    {
        return $this->hasMany(TransactionSplit::class, 'user_id');
    }

    /** @return HasMany<Reimbursement, $this> */
    public function reimbursementRequests(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'requested_by');
    }

    public function roleInGroup(Group $group): ?GroupRole
    {
        if ((int) $group->owner_id === (int) $this->id) {
            return GroupRole::Owner;
        }

        $membership = $this->groupMemberships()
            ->where('group_id', $group->id)
            ->where('status', GroupMemberStatus::Active->value)
            ->first();

        return $membership?->role;
    }

    public function isMemberOf(Group $group): bool
    {
        return $this->roleInGroup($group) !== null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'SW';
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return route('media.avatar', ['user' => $this->id, 'v' => $this->updated_at?->timestamp]);
    }
}
