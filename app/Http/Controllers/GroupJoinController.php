<?php

namespace App\Http\Controllers;

use App\Http\Requests\Group\JoinGroupRequest;
use App\Services\GroupService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupJoinController extends Controller
{
    public function __construct(private GroupService $groupService) {}

    public function create(Request $request): View
    {
        return view('groups.join', [
            'prefillCode' => (string) $request->query('code', ''),
        ]);
    }

    public function store(JoinGroupRequest $request): RedirectResponse
    {
        try {
            $group = $this->groupService->joinByInviteCode(
                user: $request->user(),
                inviteCode: $request->string('invite_code')->toString(),
            );

            return redirect()
                ->route('groups.show', $group)
                ->with('success', "Berhasil bergabung ke grup \"{$group->name}\".");
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['invite_code' => $exception->getMessage()]);
        }
    }

    public function acceptToken(Request $request, string $token): RedirectResponse
    {
        try {
            $group = $this->groupService->acceptInvitationToken($request->user(), $token);

            return redirect()
                ->route('groups.show', $group)
                ->with('success', "Undangan diterima! Anda sekarang anggota grup \"{$group->name}\".");
        } catch (DomainException $exception) {
            return redirect()
                ->route('groups.join.create')
                ->with('error', $exception->getMessage());
        }
    }
}
