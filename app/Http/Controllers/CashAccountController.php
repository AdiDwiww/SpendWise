<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cash\StoreCashAccountRequest;
use App\Models\CashAccount;
use App\Models\Group;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashAccountController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('viewAny', [CashAccount::class, $group]);

        $accounts = $group->cashAccounts()->orderByDesc('is_default')->orderBy('name')->get();
        $movements = $group->cashMovements()
            ->with(['cashAccount', 'transaction', 'creator'])
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(15);

        return view('cash.index', [
            'group' => $group->load('settings'),
            'accounts' => $accounts,
            'movements' => $movements,
            'totalBalance' => $accounts->where('is_active', true)->sum('current_balance'),
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function store(StoreCashAccountRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('manage', [CashAccount::class, $group]);

        $this->ledgerService->createCashAccount(
            group: $group,
            actor: $request->user(),
            name: $request->string('name')->toString(),
            accountType: $request->string('account_type')->toString(),
            openingBalance: (float) $request->input('opening_balance', 0),
            isDefault: $request->boolean('is_default'),
        );

        return back()->with('success', 'Akun kas berhasil ditambahkan.');
    }
}
