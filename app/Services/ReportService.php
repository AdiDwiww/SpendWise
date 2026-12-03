<?php

namespace App\Services;

use App\Enums\ReimbursementApprovalStatus;
use App\Enums\ReimbursementPayoutStatus;
use App\Enums\SplitStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private SplitCalculationService $splitService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getUserDashboardData(User $user): array
    {
        $groups = $user->groups()
            ->with(['settings', 'cashAccounts', 'users'])
            ->withCount(['transactions', 'activeMembers'])
            ->orderByDesc('updated_at')
            ->get();

        $groupIds = $groups->pluck('id');

        $totalExpenses = (float) Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->countableExpenses()
            ->sum('amount');

        $totalIncomes = (float) Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->countableIncomes()
            ->sum('amount');

        $totalCashBalance = (float) $groups->sum(fn (Group $group): float => $group->totalCashBalance());

        $totalTransactions = Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->count();

        $userPayable = (float) TransactionSplit::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [SplitStatus::Unpaid->value, SplitStatus::Partial->value])
            ->whereHas('transaction', function ($query) use ($groupIds): void {
                $query->whereIn('group_id', $groupIds)->countableExpenses();
            })
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
            ->value('total');

        $userReceivable = (float) TransactionSplit::query()
            ->where('owed_to_user_id', $user->id)
            ->where('user_id', '!=', $user->id)
            ->whereIn('status', [SplitStatus::Unpaid->value, SplitStatus::Partial->value])
            ->whereHas('transaction', function ($query) use ($groupIds): void {
                $query->whereIn('group_id', $groupIds)->countableExpenses();
            })
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
            ->value('total');

        $pendingReimbursementLiability = (float) Reimbursement::query()
            ->whereIn('group_id', $groupIds)
            ->where('approval_status', ReimbursementApprovalStatus::Approved->value)
            ->where('payout_status', ReimbursementPayoutStatus::Unpaid->value)
            ->sum('amount');

        $recentTransactions = Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->with(['group', 'category', 'creator', 'payer'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $expenseRows = Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->countableExpenses()
            ->with('category')
            ->where('transaction_date', '>=', now()->subMonths(5)->startOfMonth()->toDateString())
            ->get();

        $monthlyChart = $this->buildMonthlyExpenseSeries($expenseRows);
        $categoryChart = $this->buildCategoryBreakdown(
            Transaction::query()
                ->whereIn('group_id', $groupIds)
                ->countableExpenses()
                ->with('category')
                ->get()
        );

        $largestExpense = Transaction::query()
            ->whereIn('group_id', $groupIds)
            ->countableExpenses()
            ->with(['group', 'category'])
            ->orderByDesc('amount')
            ->first();

        return [
            'groups' => $groups,
            'totalGroups' => $groups->count(),
            'totalExpenses' => $totalExpenses,
            'totalIncomes' => $totalIncomes,
            'totalCashBalance' => $totalCashBalance,
            'totalTransactions' => $totalTransactions,
            'userPayable' => $userPayable,
            'userReceivable' => $userReceivable,
            'pendingReimbursementLiability' => $pendingReimbursementLiability,
            'recentTransactions' => $recentTransactions,
            'recentGroups' => $groups->take(4),
            'monthlyChart' => $monthlyChart,
            'categoryChart' => $categoryChart,
            'largestExpense' => $largestExpense,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getGroupReportData(Group $group, ?string $fromDate = null, ?string $toDate = null): array
    {
        $baseQuery = $group->transactions()->with(['category', 'creator', 'payer']);

        if ($fromDate !== null && $fromDate !== '') {
            $baseQuery->whereDate('transaction_date', '>=', $fromDate);
        }

        if ($toDate !== null && $toDate !== '') {
            $baseQuery->whereDate('transaction_date', '<=', $toDate);
        }

        $allTransactions = $baseQuery->orderByDesc('transaction_date')->orderByDesc('id')->get();

        $countableExpenses = $allTransactions->filter(
            fn (Transaction $t): bool => $t->type === TransactionType::Expense && $t->status->countsTowardExpense()
        );

        $countableIncomes = $allTransactions->filter(
            fn (Transaction $t): bool => in_array($t->type, [TransactionType::Income, TransactionType::Contribution], true)
                && in_array($t->status, [TransactionStatus::Approved, TransactionStatus::Paid], true)
        );

        $totalIncome = (float) $countableIncomes->sum('amount');
        $totalExpense = (float) $countableExpenses->sum('amount');
        $cashBalance = $group->totalCashBalance();

        $pendingExpensesTotal = (float) $allTransactions
            ->filter(fn (Transaction $t): bool => $t->type === TransactionType::Expense && $t->status === TransactionStatus::Pending)
            ->sum('amount');

        $unpaidReimbursements = $group->reimbursements()
            ->with(['transaction', 'requester'])
            ->where('approval_status', ReimbursementApprovalStatus::Approved->value)
            ->where('payout_status', ReimbursementPayoutStatus::Unpaid->value)
            ->get();

        $pendingApprovalReimbursements = $group->reimbursements()
            ->with(['transaction', 'requester'])
            ->where('approval_status', ReimbursementApprovalStatus::Pending->value)
            ->get();

        $categoryBreakdown = $this->buildCategoryBreakdown($countableExpenses);
        $monthlyChart = $this->buildMonthlyExpenseSeries($countableExpenses);

        $memberExpenses = $countableExpenses
            ->groupBy(fn (Transaction $t): int => (int) ($t->paid_by ?? $t->created_by))
            ->map(function (Collection $items): array {
                $first = $items->first();
                $user = $first->payer ?? $first->creator;

                return [
                    'user_name' => $user?->name ?? 'Kas Grup',
                    'count' => $items->count(),
                    'total' => (float) $items->sum('amount'),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $largestTransactions = $countableExpenses->sortByDesc('amount')->take(5)->values();

        $budgetAmount = $group->budget_amount !== null ? (float) $group->budget_amount : null;
        $budgetRemaining = $budgetAmount !== null ? max(0.0, $budgetAmount - $totalExpense) : null;
        $budgetPercent = ($budgetAmount !== null && $budgetAmount > 0)
            ? min(100, round(($totalExpense / $budgetAmount) * 100, 1))
            : null;

        return [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'cashBalance' => $cashBalance,
            'pendingExpensesTotal' => $pendingExpensesTotal,
            'unpaidReimbursementTotal' => (float) $unpaidReimbursements->sum('amount'),
            'unpaidReimbursements' => $unpaidReimbursements,
            'pendingApprovalReimbursements' => $pendingApprovalReimbursements,
            'categoryBreakdown' => $categoryBreakdown,
            'monthlyChart' => $monthlyChart,
            'memberExpenses' => $memberExpenses,
            'largestTransactions' => $largestTransactions,
            'splitSummary' => $this->splitService->getGroupSplitSummary($group),
            'budgetAmount' => $budgetAmount,
            'budgetRemaining' => $budgetRemaining,
            'budgetPercent' => $budgetPercent,
            'transactionCount' => $allTransactions->count(),
            'countableExpenses' => $countableExpenses->values(),
        ];
    }

    /**
     * @param  Collection<int, Transaction>  $expenses
     * @return array{labels: array<int, string>, totals: array<int, float>}
     */
    private function buildMonthlyExpenseSeries(Collection $expenses): array
    {
        $buckets = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $key = $month->format('Y-m');
            $buckets[$key] = [
                'label' => $month->translatedFormat('M Y'),
                'total' => 0.0,
            ];
        }

        foreach ($expenses as $expense) {
            $key = Carbon::parse($expense->transaction_date)->format('Y-m');

            if (isset($buckets[$key])) {
                $buckets[$key]['total'] += (float) $expense->amount;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'totals' => array_map(fn (array $b): float => round($b['total'], 2), array_values($buckets)),
        ];
    }

    /**
     * @param  Collection<int, Transaction>  $expenses
     * @return array<int, array{name: string, color: string, icon: string, total: float, count: int}>
     */
    private function buildCategoryBreakdown(Collection $expenses): array
    {
        return $expenses
            ->groupBy(fn (Transaction $t): string => $t->category?->name ?? 'Lainnya')
            ->map(function (Collection $items, string $name): array {
                $category = $items->first()?->category;

                return [
                    'name' => $name,
                    'color' => $category?->color ?? '#111214',
                    'icon' => $category?->icon ?? 'layers',
                    'total' => round((float) $items->sum('amount'), 2),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }
}
