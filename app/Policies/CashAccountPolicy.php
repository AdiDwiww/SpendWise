<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class CashAccountPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }

    public function manage(User $user, Group $group): bool
    {
        if ($group->isArchived()) {
            return false;
        }

        return $user->roleInGroup($group)?->canManageFinances() ?? false;
    }
}
