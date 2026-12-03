<?php

namespace App\Http\Controllers;

use App\Enums\ReimbursementApprovalStatus;
use App\Enums\ReimbursementPayoutStatus;
use App\Http\Requests\Reimbursement\PayReimbursementRequest;
use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Services\ReimbursementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class ReimbursementController extends Controller
{
    public function __construct(private ReimbursementService $reimbursementService) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('viewAny', [Reimbursement::class, $group]);

        $reimbursements = $group->reimbursements()
            ->with(['transaction.category', 'transaction.attachments', 'requester', 'approver', 'payer', 'payoutCashAccount', 'attachments'])
            ->latest()
            ->get();

        $pendingApproval = $reimbursements->where('approval_status', ReimbursementApprovalStatus::Pending);
        $awaitingPayout = $reimbursements
            ->where('approval_status', ReimbursementApprovalStatus::Approved)
            ->where('payout_status', ReimbursementPayoutStatus::Unpaid);
        $paidHistory = $reimbursements->where('payout_status', ReimbursementPayoutStatus::Paid);
        $rejectedList = $reimbursements->where('approval_status', ReimbursementApprovalStatus::Rejected);

        return view('reimbursements.index', [
            'group' => $group->load('settings'),
            'reimbursements' => $reimbursements,
            'pendingApproval' => $pendingApproval,
            'awaitingPayout' => $awaitingPayout,
            'paidHistory' => $paidHistory,
            'rejectedList' => $rejectedList,
            'cashAccounts' => $group->cashAccounts()->active()->get(),
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function storeFromTransaction(Request $request, Group $group): RedirectResponse
    {
        Gate::authorize('create', [Transaction::class, $group]);

        $validated = $request->validate([
            'transaction_id' => ['required', 'integer', 'exists:transactions,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $transaction = $group->transactions()->whereKey((int) $validated['transaction_id'])->first();

        if ($transaction === null) {
            abort(404);
        }

        try {
            $this->reimbursementService->createFromTransaction(
                group: $group,
                transaction: $transaction,
                actor: $request->user(),
                notes: $validated['notes'] ?? null,
                files: $request->file('attachments', []),
            );

            return redirect()
                ->route('groups.reimbursements.index', $group)
                ->with('success', "Pengajuan reimbursement untuk \"{$transaction->title}\" berhasil dikirim dan menunggu persetujuan Bendahara.");
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    public function approve(Request $request, Group $group, Reimbursement $reimbursement): RedirectResponse
    {
        if ((int) $reimbursement->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('approveOrReject', $reimbursement);

        try {
            $this->reimbursementService->approve($reimbursement, $request->user());

            return back()->with('success', 'Pengajuan reimbursement disetujui dan masuk ke daftar kewajiban pembayaran.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function reject(Request $request, Group $group, Reimbursement $reimbursement): RedirectResponse
    {
        if ((int) $reimbursement->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('approveOrReject', $reimbursement);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->reimbursementService->reject($reimbursement, $request->user(), $validated['reason']);

            return back()->with('success', 'Pengajuan reimbursement telah ditolak.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function pay(PayReimbursementRequest $request, Group $group, Reimbursement $reimbursement): RedirectResponse
    {
        if ((int) $reimbursement->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('pay', $reimbursement);

        try {
            $this->reimbursementService->pay(
                reimbursement: $reimbursement,
                payer: $request->user(),
                cashAccountId: (int) $request->input('cash_account_id'),
                payoutMethod: $request->string('payout_method')->toString(),
                notes: $request->input('payout_notes'),
                proof: $request->file('proof'),
            );

            return back()->with('success', 'Pembayaran reimbursement berhasil dicatat dan saldo kas telah diperbarui.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
