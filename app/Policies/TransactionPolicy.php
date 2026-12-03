<?php

namespace App\Policies;

use App\Enums\TransactionStatus;
use App\Models\Group;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $user->isMemberOf($transaction->group);
    }

    public function create(User $user, Group $group): bool
    {
        if ($group->isArchived()) {
            return false;
        }

        $role = $user->roleInGroup($group);

        if ($role === null) {
            return false;
        }

        if ($role->canManageFinances()) {
            return true;
        }

        return (bool) ($group->settings?->allow_member_create_expense ?? true);
    }

    public function manageFinances(User $user, Group $group): bool
    {
        if ($group->isArchived()) {
            return false;
        }

        return $user->roleInGroup($group)?->canManageFinances() ?? false;
    }

    public function approveOrReject(User $user, Transaction $transaction): bool
    {
        if ($transaction->group->isArchived()) {
            return false;
        }

        if ($transaction->status !== TransactionStatus::Pending) {
            return false;
        }

        return $user->roleInGroup($transaction->group)?->canManageFinances() ?? false;
    }

    public function reverse(User $user, Transaction $transaction): bool
    {
        if ($transaction->group->isArchived()) {
            return false;
        }

        if (! $transaction->status->isFinalized()) {
            return false;
        }

        return $user->roleInGroup($transaction->group)?->canManageFinances() ?? false;
    }
}
