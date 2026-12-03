<?php

namespace App\Policies;

use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }

    public function update(User $user, Group $group): bool
    {
        return $user->roleInGroup($group) === GroupRole::Owner;
    }

    public function manageSettings(User $user, Group $group): bool
    {
        return $user->roleInGroup($group) === GroupRole::Owner;
    }

    public function manageMembers(User $user, Group $group): bool
    {
        return $user->roleInGroup($group) === GroupRole::Owner;
    }

    public function inviteMembers(User $user, Group $group): bool
    {
        if ($group->isArchived()) {
            return false;
        }

        $role = $user->roleInGroup($group);

        if ($role === null) {
            return false;
        }

        if ($role === GroupRole::Owner) {
            return true;
        }

        return (bool) $group->settings?->allow_member_invite;
    }

    public function archive(User $user, Group $group): bool
    {
        return $user->roleInGroup($group) === GroupRole::Owner;
    }

    public function delete(User $user, Group $group): bool
    {
        if ($user->roleInGroup($group) !== GroupRole::Owner) {
            return false;
        }

        return $group->transactions()->count() === 0;
    }

    public function viewReports(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }

    public function exportReports(User $user, Group $group): bool
    {
        return $user->isMemberOf($group);
    }
}
