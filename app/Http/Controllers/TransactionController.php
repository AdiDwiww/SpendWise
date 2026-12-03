<?php

namespace App\Http\Controllers;

use App\Enums\FundingSource;
use App\Enums\SplitMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Models\Category;
use App\Models\Group;
use App\Models\Transaction;
use App\Services\TransactionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $transactionService) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('viewAny', [Transaction::class, $group]);

        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');
        $status = (string) $request->query('status', '');
        $categoryId = (string) $request->query('category_id', '');
        $memberId = (string) $request->query('member_id', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $query = $group->transactions()
            ->with(['category', 'creator', 'payer', 'cashAccount', 'reimbursement'])
            ->withCount(['splits', 'attachments']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('reference_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($categoryId !== '') {
            $query->where('category_id', (int) $categoryId);
        }

        if ($memberId !== '') {
            $uid = (int) $memberId;
            $query->where(function ($q) use ($uid): void {
                $q->where('created_by', $uid)->orWhere('paid_by', $uid);
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(12)->withQueryString();

        if ($request->ajax()) {
            return view('transactions.partials.list', [
                'group' => $group,
                'transactions' => $transactions,
            ]);
        }

        return view('transactions.index', [
            'group' => $group->load('settings'),
            'transactions' => $transactions,
            'categories' => Category::query()->availableForGroup($group->id)->orderBy('name')->get(),
            'members' => $group->users()->orderBy('name')->get(),
            'types' => TransactionType::cases(),
            'statuses' => TransactionStatus::cases(),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'category_id' => $categoryId,
                'member_id' => $memberId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function create(Request $request, Group $group): View
    {
        Gate::authorize('create', [Transaction::class, $group]);

        $group->load(['settings', 'cashAccounts', 'users']);
        $role = $request->user()->roleInGroup($group);
        $intent = (string) $request->query('intent', '');
        $userId = (int) $request->user()->id;

        $eligibleTransactions = collect();

        if ($intent === 'split') {
            $eligibleTransactions = $group->transactions()
                ->where('created_by', $userId)
                ->where('type', TransactionType::Expense->value)
                ->where('split_method', SplitMethod::None->value)
                ->whereNotIn('status', [TransactionStatus::Rejected->value, TransactionStatus::Cancelled->value])
                ->whereDoesntHave('splits')
                ->with(['category', 'payer'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->get();
        } elseif ($intent === 'reimbursement') {
            $eligibleTransactions = $group->transactions()
                ->where('created_by', $userId)
                ->where('type', TransactionType::Expense->value)
                ->where('funding_source', '!=', FundingSource::GroupCash->value)
                ->whereNotIn('status', [TransactionStatus::Rejected->value, TransactionStatus::Cancelled->value])
                ->whereDoesntHave('reimbursement')
                ->with('category')
                ->withCount('attachments')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->get();
        }

        return view('transactions.create', [
            'group' => $group,
            'role' => $role,
            'categories' => Category::query()->availableForGroup($group->id)->orderBy('name')->get(),
            'cashAccounts' => $group->cashAccounts()->active()->get(),
            'members' => $group->users()->orderBy('name')->get(),
            'fundingSources' => FundingSource::cases(),
            'splitMethods' => SplitMethod::cases(),
            'defaultType' => (string) $request->query('type', TransactionType::Expense->value),
            'intent' => $intent,
            'eligibleTransactions' => $eligibleTransactions,
        ]);
    }

    public function store(StoreTransactionRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('create', [Transaction::class, $group]);

        $validated = $request->validated();
        $rawSplits = (array) ($validated['split_participants'] ?? []);
        $normalizedSplits = [];

        foreach ($rawSplits as $item) {
            if (! is_array($item)) {
                continue;
            }

            $selected = array_key_exists('selected', $item)
                ? filter_var($item['selected'], FILTER_VALIDATE_BOOLEAN)
                : true;

            if ($selected && isset($item['user_id'])) {
                $normalizedSplits[] = [
                    'user_id' => (int) $item['user_id'],
                    'value' => $item['value'] ?? null,
                ];
            }
        }

        $validated['splits'] = $normalizedSplits;
        $validated['request_reimbursement'] = $request->boolean('request_reimbursement');

        try {
            $transaction = $this->transactionService->createTransaction(
                group: $group,
                actor: $request->user(),
                data: $validated,
                files: $request->file('attachments', []),
            );

            if ($transaction->reimbursement !== null) {
                return redirect()
                    ->route('groups.reimbursements.index', $group)
                    ->with('success', "Pengajuan reimbursement ({$transaction->reference_code}) berhasil dikirim dan menunggu persetujuan Bendahara.");
            }

            if ($request->input('intent') === 'split') {
                return redirect()
                    ->route('groups.splits.index', $group)
                    ->with('success', "Tagihan split bill ({$transaction->reference_code}) berhasil dicatat.");
            }

            return redirect()
                ->route('groups.transactions.show', [$group, $transaction])
                ->with('success', "Transaksi {$transaction->reference_code} berhasil dicatat.");
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['amount' => $exception->getMessage()]);
        }
    }

    public function show(Request $request, Group $group, Transaction $transaction): View
    {
        if ((int) $transaction->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('view', $transaction);

        $transaction->load([
            'category',
            'cashAccount',
            'creator',
            'payer',
            'approver',
            'reverser',
            'parentTransaction',
            'childTransactions',
            'splits.user',
            'splits.owedToUser',
            'splits.payments.payer',
            'reimbursement.requester',
            'reimbursement.payoutCashAccount',
            'cashMovements.cashAccount',
            'attachments.uploader',
        ]);

        return view('transactions.show', [
            'group' => $group->load('settings'),
            'transaction' => $transaction,
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function approve(Request $request, Group $group, Transaction $transaction): RedirectResponse
    {
        if ((int) $transaction->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('approveOrReject', $transaction);

        try {
            $this->transactionService->approveExpense($transaction, $request->user());

            return back()->with('success', 'Transaksi berhasil disetujui.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function reject(Request $request, Group $group, Transaction $transaction): RedirectResponse
    {
        if ((int) $transaction->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('approveOrReject', $transaction);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->transactionService->rejectExpense($transaction, $request->user(), $validated['reason']);

            return back()->with('success', 'Pengajuan transaksi telah ditolak.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function reverse(Request $request, Group $group, Transaction $transaction): RedirectResponse
    {
        if ((int) $transaction->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('reverse', $transaction);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->transactionService->reverseTransaction($transaction, $request->user(), $validated['reason']);

            return back()->with('success', 'Transaksi dibatalkan dengan jurnal pembalik (reversal).');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
