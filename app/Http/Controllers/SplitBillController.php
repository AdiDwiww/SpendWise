<?php

namespace App\Http\Controllers;

use App\Enums\SplitMethod;
use App\Models\Group;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use App\Services\SplitCalculationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class SplitBillController extends Controller
{
    public function __construct(private SplitCalculationService $splitService) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);

        $summary = $this->splitService->getGroupSplitSummary($group);

        $splitTransactions = $group->transactions()
            ->countableExpenses()
            ->where('split_method', '!=', SplitMethod::None->value)
            ->with(['payer', 'category', 'splits.user', 'splits.owedToUser'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10);

        $openSplits = TransactionSplit::query()
            ->whereHas('transaction', function ($query) use ($group): void {
                $query->where('group_id', $group->id)->countableExpenses();
            })
            ->whereIn('status', ['unpaid', 'partial'])
            ->with(['transaction', 'user', 'owedToUser'])
            ->latest()
            ->get();

        $settlementHistory = $group->payments()
            ->with(['payer', 'payee', 'split.transaction'])
            ->latest('payment_date')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('splits.index', [
            'group' => $group->load('settings'),
            'summary' => $summary,
            'splitTransactions' => $splitTransactions,
            'openSplits' => $openSplits,
            'settlementHistory' => $settlementHistory,
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function storeFromTransaction(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('create', [Transaction::class, $group]);

        $validated = $request->validate([
            'transaction_id' => ['required', 'integer', 'exists:transactions,id'],
            'split_method' => ['required', Rule::in([
                SplitMethod::Equal->value,
                SplitMethod::Custom->value,
                SplitMethod::Percentage->value,
                SplitMethod::Shares->value,
            ])],
            'split_participants' => ['required', 'array', 'min:1'],
            'split_participants.*.selected' => ['nullable', 'boolean'],
            'split_participants.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'split_participants.*.value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $transaction = $group->transactions()->whereKey((int) $validated['transaction_id'])->first();

        if ($transaction === null) {
            abort(404);
        }

        $activeUserIds = $group->users()->pluck('users.id')->map(fn ($id): int => (int) $id)->all();
        $participants = [];

        foreach ((array) $validated['split_participants'] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $selected = array_key_exists('selected', $item)
                ? filter_var($item['selected'], FILTER_VALIDATE_BOOLEAN)
                : true;

            $uid = (int) ($item['user_id'] ?? 0);

            if ($selected && in_array($uid, $activeUserIds, true)) {
                $participants[] = [
                    'user_id' => $uid,
                    'value' => $item['value'] ?? null,
                ];
            }
        }

        try {
            $this->splitService->convertTransactionToSplit(
                group: $group,
                transaction: $transaction,
                actor: $request->user(),
                method: SplitMethod::from((string) $validated['split_method']),
                participants: $participants,
            );

            return redirect()
                ->route('groups.splits.index', $group)
                ->with('success', "Transaksi \"{$transaction->title}\" berhasil dibagi menjadi split bill.");
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }
}
