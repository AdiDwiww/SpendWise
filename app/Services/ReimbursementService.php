<?php

namespace App\Services;

use App\Enums\CashMovementDirection;
use App\Enums\CashMovementType;
use App\Enums\FundingSource;
use App\Enums\GroupRole;
use App\Enums\ReimbursementApprovalStatus;
use App\Enums\ReimbursementPayoutStatus;
use App\Enums\SplitMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\CashAccount;
use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ExpenseSubmittedNotification;
use App\Notifications\ReimbursementPaidNotification;
use App\Support\Money;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReimbursementService
{
    public function __construct(
        private TransactionService $transactionService,
        private LedgerService $ledgerService,
        private ActivityLogger $activityLogger,
    ) {}

    public function approve(Reimbursement $reimbursement, User $approver): Reimbursement
    {
        $this->transactionService->approveExpense($reimbursement->transaction, $approver);

        return $reimbursement->fresh(['transaction', 'requester']) ?? $reimbursement;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function createFromTransaction(
        Group $group,
        Transaction $transaction,
        User $actor,
        ?string $notes = null,
        array $files = [],
    ): Reimbursement {
        return DB::transaction(function () use ($group, $transaction, $actor, $notes, $files): Reimbursement {
            $group->loadMissing('settings');

            if (! ($group->settings?->enable_reimbursement ?? false)) {
                throw new DomainException('Fitur reimbursement tidak aktif pada grup ini.');
            }

            $locked = Transaction::query()
                ->with(['reimbursement', 'group'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->group_id !== (int) $group->id) {
                throw new DomainException('Transaksi tidak berasal dari grup ini.');
            }

            if ((int) $locked->created_by !== (int) $actor->id) {
                throw new DomainException('Anda hanya dapat mengajukan reimbursement untuk transaksi yang Anda buat sendiri.');
            }

            if ($locked->type !== TransactionType::Expense) {
                throw new DomainException('Hanya transaksi pengeluaran yang dapat diajukan reimbursement.');
            }

            if ($locked->funding_source === FundingSource::GroupCash) {
                throw new DomainException('Pengeluaran dari kas grup tidak dapat diajukan sebagai reimbursement.');
            }

            if (in_array($locked->status, [TransactionStatus::Rejected, TransactionStatus::Cancelled], true)) {
                throw new DomainException('Transaksi yang ditolak atau dibatalkan tidak dapat diajukan reimbursement.');
            }

            if ($locked->reimbursement !== null) {
                throw new DomainException('Transaksi ini sudah pernah diajukan sebagai reimbursement.');
            }

            $locked->update([
                'status' => TransactionStatus::Pending,
                'approved_by' => null,
                'approved_at' => null,
                'notes' => $notes ?: $locked->notes,
            ]);

            $reimbursement = Reimbursement::query()->create([
                'group_id' => $group->id,
                'transaction_id' => $locked->id,
                'requested_by' => $locked->paid_by ?? $actor->id,
                'amount' => $locked->amount,
                'approval_status' => ReimbursementApprovalStatus::Pending,
                'payout_status' => ReimbursementPayoutStatus::Unpaid,
            ]);

            $this->transactionService->storeAttachments($group, $locked, $actor, $files);

            $this->activityLogger->log(
                group: $group,
                actor: $actor,
                action: 'reimbursement.requested',
                description: "Mengajukan reimbursement untuk transaksi {$locked->title} (".Money::format($locked->amount, $group->currency).')',
                subject: $reimbursement,
            );

            $managers = $group->users()
                ->wherePivotIn('role', [GroupRole::Owner->value, GroupRole::Treasurer->value])
                ->where('users.id', '!=', $actor->id)
                ->get();

            $locked->loadMissing(['creator', 'group']);
            foreach ($managers as $manager) {
                $manager->notify(new ExpenseSubmittedNotification($locked, true));
            }

            return $reimbursement->fresh(['transaction', 'requester']) ?? $reimbursement;
        });
    }

    public function reject(Reimbursement $reimbursement, User $approver, string $reason): Reimbursement
    {
        $this->transactionService->rejectExpense($reimbursement->transaction, $approver, $reason);

        return $reimbursement->fresh(['transaction', 'requester']) ?? $reimbursement;
    }

    public function pay(
        Reimbursement $reimbursement,
        User $payer,
        int $cashAccountId,
        string $payoutMethod,
        ?string $notes = null,
        ?UploadedFile $proof = null,
    ): Reimbursement {
        return DB::transaction(function () use ($reimbursement, $payer, $cashAccountId, $payoutMethod, $notes, $proof): Reimbursement {
            $locked = Reimbursement::query()
                ->with(['group', 'transaction', 'requester'])
                ->whereKey($reimbursement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBePaid()) {
                throw new DomainException('Reimbursement ini tidak dapat dibayar (belum disetujui atau sudah pernah diganti).');
            }

            $cashAccount = CashAccount::query()
                ->where('group_id', $locked->group_id)
                ->whereKey($cashAccountId)
                ->where('is_active', true)
                ->first();

            if ($cashAccount === null) {
                throw new DomainException('Akun kas pembayar tidak ditemukan pada grup ini.');
            }

            $payoutTransaction = Transaction::query()->create([
                'group_id' => $locked->group_id,
                'category_id' => $locked->transaction->category_id,
                'cash_account_id' => $cashAccount->id,
                'created_by' => $payer->id,
                'paid_by' => $payer->id,
                'parent_transaction_id' => $locked->transaction_id,
                'reference_code' => 'RMB-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'type' => TransactionType::Reimbursement,
                'title' => "Pembayaran Reimbursement: {$locked->transaction->title}",
                'description' => "Penggantian dana kepada {$locked->requester->name}",
                'amount' => $locked->amount,
                'funding_source' => FundingSource::GroupCash,
                'split_method' => SplitMethod::None,
                'transaction_date' => now()->toDateString(),
                'status' => TransactionStatus::Paid,
                'notes' => $notes,
                'approved_by' => $payer->id,
                'approved_at' => now(),
            ]);

            $this->ledgerService->recordMovement(
                account: $cashAccount,
                actor: $payer,
                direction: CashMovementDirection::Out,
                amount: (float) $locked->amount,
                movementType: CashMovementType::ReimbursementPayout,
                transaction: $payoutTransaction,
                reason: "Pencairan reimbursement {$locked->transaction->reference_code} ke {$locked->requester->name}",
            );

            $locked->update([
                'payout_status' => ReimbursementPayoutStatus::Paid,
                'payout_transaction_id' => $payoutTransaction->id,
                'paid_by' => $payer->id,
                'paid_at' => now(),
                'payout_cash_account_id' => $cashAccount->id,
                'payout_method' => $payoutMethod,
                'payout_notes' => $notes,
            ]);

            $locked->transaction->update([
                'status' => TransactionStatus::Reimbursed,
            ]);

            if ($proof !== null) {
                $this->transactionService->storeAttachments($locked->group, $locked, $payer, [$proof]);
            }

            $this->activityLogger->log(
                group: $locked->group,
                actor: $payer,
                action: 'reimbursement.paid',
                description: "Membayar reimbursement {$locked->transaction->title} (".Money::format($locked->amount, $locked->group->currency).") kepada {$locked->requester->name}",
                subject: $locked,
            );

            if ((int) $locked->requested_by !== (int) $payer->id) {
                $locked->requester->notify(new ReimbursementPaidNotification($locked->fresh(['group', 'transaction']) ?? $locked));
            }

            return $locked->fresh(['transaction', 'payoutTransaction', 'requester', 'payoutCashAccount', 'attachments']) ?? $locked;
        });
    }
}
