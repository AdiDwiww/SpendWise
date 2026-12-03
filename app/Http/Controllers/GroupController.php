<?php

namespace App\Http\Controllers;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\GroupType;
use App\Http\Requests\Group\StoreGroupRequest;
use App\Http\Requests\Group\UpdateGroupRequest;
use App\Models\Group;
use App\Services\ActivityLogger;
use App\Services\GroupService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function __construct(
        private GroupService $groupService,
        private ReportService $reportService,
        private ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', 'active');
        $typeFilter = (string) $request->query('type', '');

        $query = $user->groups()
            ->with(['settings', 'cashAccounts', 'users'])
            ->withCount(['transactions', 'activeMembers']);

        if ($statusFilter === 'active') {
            $query->whereNull('archived_at');
        } elseif ($statusFilter === 'archived') {
            $query->whereNotNull('archived_at');
        }

        if ($typeFilter !== '') {
            $query->where('type', $typeFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $groups = $query->orderByDesc('updated_at')->paginate(9)->withQueryString();

        if ($request->ajax()) {
            return view('groups.partials.list', [
                'groups' => $groups,
            ]);
        }

        return view('groups.index', [
            'groups' => $groups,
            'groupTypes' => GroupType::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
        ]);
    }

    public function create(): View
    {
        return view('groups.create', [
            'groupTypes' => GroupType::cases(),
            'financialModes' => FinancialMode::cases(),
            'durationTypes' => DurationType::cases(),
        ]);
    }

    public function store(StoreGroupRequest $request): RedirectResponse
    {
        $group = $this->groupService->createGroup(
            owner: $request->user(),
            data: $request->validated(),
            photo: $request->file('photo'),
        );

        return redirect()
            ->route('groups.show', $group)
            ->with('success', "Grup \"{$group->name}\" berhasil dibuat! Kode undangan: {$group->invite_code}");
    }

    public function show(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);

        $group->load(['owner', 'settings', 'cashAccounts', 'users']);
        $report = $this->reportService->getGroupReportData($group);

        $recentTransactions = $group->transactions()
            ->with(['category', 'creator', 'payer'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentLogs = $group->activityLogs()
            ->with('actor')
            ->latest()
            ->limit(6)
            ->get();

        return view('groups.show', [
            'group' => $group,
            'report' => $report,
            'recentTransactions' => $recentTransactions,
            'recentLogs' => $recentLogs,
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function edit(Group $group): RedirectResponse
    {
        Gate::authorize('update', $group);

        return redirect()->route('groups.settings.edit', $group);
    }

    public function update(UpdateGroupRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('update', $group);

        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($group->photo_path) {
                Storage::disk('public')->delete($group->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('group-photos', 'public');
        } elseif ($request->boolean('remove_photo')) {
            if ($group->photo_path) {
                Storage::disk('public')->delete($group->photo_path);
            }

            $data['photo_path'] = null;
        }

        unset($data['photo'], $data['remove_photo']);

        if (($data['duration_type'] ?? '') === DurationType::Ongoing->value) {
            $data['end_date'] = null;
        }

        $group->update($data);

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'group.updated',
            description: "Memperbarui informasi profil grup {$group->name}",
            subject: $group,
        );

        return redirect()
            ->route('groups.settings.edit', $group)
            ->with('success', 'Informasi grup berhasil diperbarui.');
    }

    public function archive(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('archive', $group);

        $group->update(['archived_at' => now()]);

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'group.archived',
            description: 'Mengarsipkan grup (mode hanya-baca)',
            subject: $group,
        );

        return back()->with('success', 'Grup berhasil diarsipkan. Seluruh riwayat transaksi tetap dapat dilihat.');
    }

    public function unarchive(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('archive', $group);

        $group->update(['archived_at' => null]);

        $this->activityLogger->log(
            group: $group,
            actor: $request->user(),
            action: 'group.unarchived',
            description: 'Mengaktifkan kembali grup dari arsip',
            subject: $group,
        );

        return back()->with('success', 'Grup diaktifkan kembali.');
    }

    public function destroy(Request $request, Group $group): RedirectResponse
    {
        if ($request->user()->cannot('delete', $group)) {
            return back()->with('error', 'Grup yang sudah memiliki transaksi tidak boleh dihapus permanen demi integritas audit. Gunakan fitur Arsipkan Grup.');
        }

        $name = $group->name;
        $group->delete();

        return redirect()
            ->route('groups.index')
            ->with('success', "Grup \"{$name}\" berhasil dihapus.");
    }
}
