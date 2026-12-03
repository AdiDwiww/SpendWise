<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\User;

class ReimbursementPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }

    public function approveOrReject(User $user, Reimbursement $reimbursement): bool
    {
        if ($reimbursement->group->isArchived()) {
            return false;
        }

        if (! $reimbursement->canBeApproved()) {
            return false;
        }

        return $user->roleInGroup($reimbursement->group)?->canManageFinances() ?? false;
    }

    public function pay(User $user, Reimbursement $reimbursement): bool
    {
        if ($reimbursement->group->isArchived()) {
            return false;
        }

        if (! $reimbursement->canBePaid()) {
            return false;
        }

        return $user->roleInGroup($reimbursement->group)?->canManageFinances() ?? false;
    }
}
