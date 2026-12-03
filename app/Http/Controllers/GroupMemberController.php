<?php

namespace App\Http\Controllers;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupRole;
use App\Http\Requests\Group\InviteMemberRequest;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Services\ActivityLogger;
use App\Services\GroupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GroupMemberController extends Controller
{
    public function __construct(
        private GroupService $groupService,
        private ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);

        $members = $group->activeMembers()
            ->with('user')
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 WHEN role = 'treasurer' THEN 1 ELSE 2 END")
            ->orderBy('joined_at')
            ->get();

        $invitations = $group->invitations()
            ->with('inviter')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('groups.members', [
            'group' => $group->load('settings'),
            'members' => $members,
            'invitations' => $invitations,
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function invite(InviteMemberRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('inviteMembers', $group);

        $days = (int) ($request->input('expires_in_days', 7));
        $role = $request->user()->roleInGroup($group) === GroupRole::Owner
            ? GroupRole::from($request->string('role')->toString())
            : GroupRole::Member;

        $invitation = GroupInvitation::query()->create([
            'group_id' => $group->id,
            'invited_by' => $request->user()->id,
            'email' => $request->input('email'),
            'token' => Str::random(40),
            'role' => $role,
            'status' => 'pending',
            'expires_at' => now()->addDays($days),
        ]);

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'member.invited',
            description: $invitation->email
                ? "Mengundang {$invitation->email} sebagai {$role->label()}"
                : "Membuat tautan undangan {$role->label()}",
            subject: $invitation,
        );

        $link = route('groups.invitations.accept', $invitation->token);

        return back()->with('success', "Undangan berhasil dibuat! Tautan undangan: {$link}");
    }

    public function regenerateCode(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        $newCode = $this->groupService->generateUniqueInviteCode();
        $group->update(['invite_code' => $newCode]);

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'group.invite_code_regenerated',
            description: 'Membuat ulang kode undangan grup',
            subject: $group,
        );

        return back()->with('success', "Kode undangan diperbarui menjadi {$newCode}.");
    }

    public function updateRole(Request $request, Group $group, GroupMember $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $group);

        if ((int) $member->group_id !== (int) $group->id) {
            abort(404);
        }

        if ($member->role === GroupRole::Owner || (int) $member->user_id === (int) $group->owner_id) {
            return back()->with('error', 'Role pemilik utama grup tidak dapat diubah.');
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in([GroupRole::Treasurer->value, GroupRole::Member->value])],
        ]);

        $newRole = GroupRole::from($validated['role']);
        $member->update(['role' => $newRole]);
        $member->load('user');

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'member.role_updated',
            description: "Mengubah role {$member->user->name} menjadi {$newRole->label()}",
            subject: $member,
        );

        return back()->with('success', "Role {$member->user->name} berhasil diubah menjadi {$newRole->label()}.");
    }

    public function destroy(Request $request, Group $group, GroupMember $member): RedirectResponse
    {
        if ((int) $member->group_id !== (int) $group->id) {
            abort(404);
        }

        $actor = $request->user();
        $isSelfLeaving = (int) $member->user_id === (int) $actor->id;

        if (! $isSelfLeaving) {
            Gate::authorize('manageMembers', $group);
        }

        if ($member->role === GroupRole::Owner || (int) $member->user_id === (int) $group->owner_id) {
            return back()->with('error', 'Pemilik grup tidak dapat dikeluarkan atau keluar dari grup.');
        }

        $member->load('user');
        $member->update([
            'status' => $isSelfLeaving ? GroupMemberStatus::Left : GroupMemberStatus::Removed,
            'left_at' => now(),
        ]);

        $this->activityLogger->log(
            group: $group,
            actor: $actor,
            action: $isSelfLeaving ? 'member.left' : 'member.removed',
            description: $isSelfLeaving
                ? "{$member->user->name} keluar dari grup"
                : "Mengeluarkan {$member->user->name} dari grup",
            subject: $member,
        );

        if ($isSelfLeaving) {
            return redirect()->route('groups.index')->with('success', "Anda telah keluar dari grup \"{$group->name}\".");
        }

        return back()->with('success', "{$member->user->name} telah dikeluarkan dari grup.");
    }
}
