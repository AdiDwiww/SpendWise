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
use App\Models\Attachment;
use App\Models\CashAccount;
use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ExpenseSubmittedNotification;
use App\Notifications\TransactionStatusUpdatedNotification;
use App\Support\Money;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TransactionService
{
    public function __construct(
        private LedgerService $ledgerService,
        private SplitCalculationService $splitService,
        private ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function createTransaction(Group $group, User $actor, array $data, array $files = []): Transaction
    {
        return DB::transaction(function () use ($group, $actor, $data, $files): Transaction {
            $group->loadMissing('settings');

            $type = ($data['type'] ?? null) instanceof TransactionType
                ? $data['type']
                : TransactionType::from((string) $data['type']);

            $amountCents = Money::toCents((float) ($data['amount'] ?? 0));

            if ($amountCents <= 0) {
                throw new InvalidArgumentException('Nominal transaksi harus lebih besar dari nol.');
            }

            $amount = (float) Money::fromCents($amountCents);
            $role = $actor->roleInGroup($group);

            if ($role === null) {
                throw new DomainException('Anda bukan anggota grup ini.');
            }

            $referenceCode = $this->generateReferenceCode($type);

            if (in_array($type, [TransactionType::Income, TransactionType::Contribution], true)) {
                return $this->createCashInflow($group, $actor, $role, $type, $referenceCode, $amount, $data, $files);
            }

            if ($type === TransactionType::Adjustment) {
                return $this->createAdjustment($group, $actor, $role, $referenceCode, $amount, $data, $files);
            }

            if ($type === TransactionType::Expense) {
                return $this->createExpense($group, $actor, $role, $referenceCode, $amount, $data, $files);
            }

            throw new DomainException('Jenis transaksi ini harus diproses melalui modul terkait.');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    private function createCashInflow(
        Group $group,
        User $actor,
        GroupRole $role,
        TransactionType $type,
        string $referenceCode,
        float $amount,
        array $data,
        array $files,
    ): Transaction {
        if (! $role->canManageFinances()) {
            throw new DomainException('Hanya Owner atau Bendahara yang dapat mencatat pemasukan kas.');
        }

        $cashAccount = $this->resolveCashAccount($group, $actor, isset($data['cash_account_id']) ? (int) $data['cash_account_id'] : null);

        $transaction = Transaction::query()->create([
            'group_id' => $group->id,
            'category_id' => $data['category_id'] ?? null,
            'cash_account_id' => $cashAccount->id,
            'created_by' => $actor->id,
            'paid_by' => $data['paid_by'] ?? $actor->id,
            'reference_code' => $referenceCode,
            'type' => $type,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => Money::fromCents(Money::toCents($amount)),
            'funding_source' => FundingSource::GroupCash,
            'split_method' => SplitMethod::None,
            'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
            'status' => TransactionStatus::Paid,
            'notes' => $data['notes'] ?? null,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $movementType = $type === TransactionType::Contribution
            ? CashMovementType::Contribution
            : CashMovementType::Income;

        $this->ledgerService->recordMovement(
            account: $cashAccount,
            actor: $actor,
            direction: CashMovementDirection::In,
            amount: $amount,
            movementType: $movementType,
            transaction: $transaction,
            reason: $transaction->title,
        );

        $this->storeAttachments($group, $transaction, $actor, $files);

        $this->activityLogger->log(
            group: $group,
            actor: $actor,
            action: 'transaction.created',
            description: "Mencatat {$type->label()} {$transaction->title} (".Money::format($amount, $group->currency).')',
            subject: $transaction,
        );

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    private function createAdjustment(
        Group $group,
        User $actor,
        GroupRole $role,
        string $referenceCode,
        float $amount,
        array $data,
        array $files,
    ): Transaction {
        if (! $role->canManageFinances()) {
            throw new DomainException('Hanya Owner atau Bendahara yang dapat melakukan penyesuaian saldo.');
        }

        $reason = trim((string) ($data['notes'] ?? $data['description'] ?? ''));

        if ($reason === '') {
            throw new InvalidArgumentException('Penyesuaian saldo wajib disertai alasan yang jelas untuk jejak audit.');
        }

        $directionStr = ($data['adjustment_direction'] ?? 'in') === 'out' ? 'out' : 'in';
        $direction = $directionStr === 'out' ? CashMovementDirection::Out : CashMovementDirection::In;
        $cashAccount = $this->resolveCashAccount($group, $actor, isset($data['cash_account_id']) ? (int) $data['cash_account_id'] : null);

        $transaction = Transaction::query()->create([
            'group_id' => $group->id,
            'category_id' => $data['category_id'] ?? null,
            'cash_account_id' => $cashAccount->id,
            'created_by' => $actor->id,
            'paid_by' => $actor->id,
            'reference_code' => $referenceCode,
            'type' => TransactionType::Adjustment,
            'title' => $data['title'],
            'description' => $data['description'] ?? $reason,
            'amount' => Money::fromCents(Money::toCents($amount)),
            'adjustment_direction' => $directionStr,
            'funding_source' => FundingSource::GroupCash,
            'split_method' => SplitMethod::None,
            'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
            'status' => TransactionStatus::Approved,
            'notes' => $reason,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $this->ledgerService->recordMovement(
            account: $cashAccount,
            actor: $actor,
            direction: $direction,
            amount: $amount,
            movementType: CashMovementType::Adjustment,
            transaction: $transaction,
            reason: $reason,
        );

        $this->storeAttachments($group, $transaction, $actor, $files);

        $this->activityLogger->log(
            group: $group,
            actor: $actor,
            action: 'transaction.adjustment',
            description: "Penyesuaian saldo ({$direction->label()}) {$transaction->title}: {$reason}",
            subject: $transaction,
        );

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    private function createExpense(
        Group $group,
        User $actor,
        GroupRole $role,
        string $referenceCode,
        float $amount,
        array $data,
        array $files,
    ): Transaction {
        $fundingSource = ($data['funding_source'] ?? null) instanceof FundingSource
            ? $data['funding_source']
            : FundingSource::from((string) ($data['funding_source'] ?? FundingSource::PersonalMoney->value));

        $splitMethod = ($data['split_method'] ?? null) instanceof SplitMethod
            ? $data['split_method']
            : SplitMethod::from((string) ($data['split_method'] ?? SplitMethod::None->value));

        $isReimbursable = $fundingSource === FundingSource::PersonalMoney
            && (bool) ($group->settings?->enable_reimbursement ?? false)
            && (bool) ($data['request_reimbursement'] ?? false);

        if ($fundingSource === FundingSource::GroupCash && ! ($group->settings?->enable_cash_management ?? false)) {
            throw new DomainException('Manajemen kas grup belum diaktifkan pada pengaturan grup ini.');
        }

        if ($splitMethod !== SplitMethod::None && ! ($group->settings?->enable_split_bill ?? true)) {
            throw new DomainException('Fitur Split Bill sedang dinonaktifkan pada grup ini.');
        }

        $cashAccount = null;

        if ($fundingSource === FundingSource::GroupCash) {
            $cashAccount = $this->resolveCashAccount($group, $actor, isset($data['cash_account_id']) ? (int) $data['cash_account_id'] : null);
        }

        $paidById = $fundingSource === FundingSource::GroupCash
            ? null
            : (int) ($data['paid_by'] ?? $actor->id);

        $needsApproval = $isReimbursable
            || ((bool) ($group->settings?->require_expense_approval ?? false) && ! $role->canManageFinances());

        $initialStatus = $needsApproval ? TransactionStatus::Pending : TransactionStatus::Paid;

        $transaction = Transaction::query()->create([
            'group_id' => $group->id,
            'category_id' => $data['category_id'] ?? null,
            'cash_account_id' => $cashAccount?->id,
            'created_by' => $actor->id,
            'paid_by' => $paidById,
            'reference_code' => $referenceCode,
            'type' => TransactionType::Expense,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => Money::fromCents(Money::toCents($amount)),
            'funding_source' => $fundingSource,
            'split_method' => $splitMethod,
            'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
            'status' => $initialStatus,
            'notes' => $data['notes'] ?? null,
            'approved_by' => $needsApproval ? null : $actor->id,
            'approved_at' => $needsApproval ? null : now(),
        ]);

        if ($splitMethod !== SplitMethod::None) {
            /** @var array<int, array{user_id: int, value?: float|int|string|null}> $participants */
            $participants = $data['splits'] ?? [];
            $this->splitService->attachSplitsToTransaction($transaction, $splitMethod, $participants);
        }

        if ($isReimbursable) {
            Reimbursement::query()->create([
                'group_id' => $group->id,
                'transaction_id' => $transaction->id,
                'requested_by' => $paidById ?? $actor->id,
                'amount' => Money::fromCents(Money::toCents($amount)),
                'approval_status' => ReimbursementApprovalStatus::Pending,
                'payout_status' => ReimbursementPayoutStatus::Unpaid,
            ]);
        }

        // Only deduct group cash immediately if already finalized (not pending)
        if ($fundingSource === FundingSource::GroupCash && $initialStatus === TransactionStatus::Paid && $cashAccount !== null) {
            $this->ledgerService->recordMovement(
                account: $cashAccount,
                actor: $actor,
                direction: CashMovementDirection::Out,
                amount: $amount,
                movementType: CashMovementType::ExpenseCash,
                transaction: $transaction,
                reason: $transaction->title,
            );
        }

        $this->storeAttachments($group, $transaction, $actor, $files);

        $this->activityLogger->log(
            group: $group,
            actor: $actor,
            action: 'transaction.created',
            description: "Mencatat pengeluaran {$transaction->title} (".Money::format($amount, $group->currency).') ['.$initialStatus->label().']',
            subject: $transaction,
        );

        if ($needsApproval) {
            $this->notifyManagers($group, $actor, new ExpenseSubmittedNotification($transaction->loadMissing(['creator', 'group']), $isReimbursable));
        }

        return $transaction->fresh(['splits', 'reimbursement', 'attachments']) ?? $transaction;
    }

    public function approveExpense(Transaction $transaction, User $approver): Transaction
    {
        return DB::transaction(function () use ($transaction, $approver): Transaction {
            $locked = Transaction::query()
                ->with(['group.settings', 'cashAccount', 'reimbursement', 'creator'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending) {
                throw new DomainException('Hanya transaksi berstatus Menunggu yang dapat disetujui.');
            }

            if ($locked->funding_source === FundingSource::GroupCash) {
                $cashAccount = $locked->cashAccount ?? $this->resolveCashAccount($locked->group, $approver, null);

                $this->ledgerService->recordMovement(
                    account: $cashAccount,
                    actor: $approver,
                    direction: CashMovementDirection::Out,
                    amount: (float) $locked->amount,
                    movementType: CashMovementType::ExpenseCash,
                    transaction: $locked,
                    reason: "Persetujuan pengeluaran: {$locked->title}",
                );

                $locked->update([
                    'cash_account_id' => $cashAccount->id,
                    'status' => TransactionStatus::Paid,
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);
            } elseif ($locked->reimbursement !== null) {
                // Approval of personal-money expense moves it to Approved (liability), NOT Paid/Reimbursed and NO cash deduction yet.
                $locked->update([
                    'status' => TransactionStatus::Approved,
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);

                $locked->reimbursement->update([
                    'approval_status' => ReimbursementApprovalStatus::Approved,
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);
            } else {
                $locked->update([
                    'status' => TransactionStatus::Approved,
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);
            }

            $this->activityLogger->log(
                group: $locked->group,
                actor: $approver,
                action: 'transaction.approved',
                description: "Menyetujui pengeluaran {$locked->title}",
                subject: $locked,
            );

            if ((int) $locked->created_by !== (int) $approver->id) {
                $locked->creator->notify(new TransactionStatusUpdatedNotification($locked, 'disetujui'));
            }

            return $locked->fresh() ?? $locked;
        });
    }

    public function rejectExpense(Transaction $transaction, User $approver, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $approver, $reason): Transaction {
            $cleanReason = trim($reason);

            if ($cleanReason === '') {
                throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
            }

            $locked = Transaction::query()
                ->with(['group', 'reimbursement', 'creator'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending) {
                throw new DomainException('Hanya transaksi berstatus Menunggu yang dapat ditolak.');
            }

            $locked->update([
                'status' => TransactionStatus::Rejected,
                'rejected_reason' => $cleanReason,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            if ($locked->reimbursement !== null) {
                $locked->reimbursement->update([
                    'approval_status' => ReimbursementApprovalStatus::Rejected,
                    'payout_status' => ReimbursementPayoutStatus::Cancelled,
                    'rejection_reason' => $cleanReason,
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);
            }

            $this->activityLogger->log(
                group: $locked->group,
                actor: $approver,
                action: 'transaction.rejected',
                description: "Menolak pengeluaran {$locked->title}: {$cleanReason}",
                subject: $locked,
            );

            if ((int) $locked->created_by !== (int) $approver->id) {
                $locked->creator->notify(new TransactionStatusUpdatedNotification($locked, 'ditolak', $cleanReason));
            }

            return $locked->fresh() ?? $locked;
        });
    }

    public function reverseTransaction(Transaction $transaction, User $actor, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor, $reason): Transaction {
            $cleanReason = trim($reason);

            if ($cleanReason === '') {
                throw new InvalidArgumentException('Alasan pembatalan (reversal) wajib diisi untuk menjaga jejak audit.');
            }

            $locked = Transaction::query()
                ->with(['group', 'cashMovements.cashAccount', 'reimbursement', 'parentTransaction.reimbursement'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->isFinalized()) {
                throw new DomainException('Hanya transaksi yang sudah disetujui/dibayar yang dapat dilakukan reversal.');
            }

            if ($locked->type === TransactionType::Expense
                && $locked->reimbursement !== null
                && $locked->reimbursement->payout_status === ReimbursementPayoutStatus::Paid) {
                throw new DomainException('Pengeluaran ini sudah melalui pencairan reimbursement. Lakukan pembatalan pada transaksi pembayaran reimbursement terlebih dahulu.');
            }

            // Reverse any cash movements generated by this transaction
            foreach ($locked->cashMovements as $movement) {
                $reverseDirection = $movement->direction === CashMovementDirection::In
                    ? CashMovementDirection::Out
                    : CashMovementDirection::In;

                $this->ledgerService->recordMovement(
                    account: $movement->cashAccount,
                    actor: $actor,
                    direction: $reverseDirection,
                    amount: (float) $movement->amount,
                    movementType: CashMovementType::Reversal,
                    transaction: $locked,
                    reason: "Reversal {$locked->reference_code}: {$cleanReason}",
                );
            }

            if ($locked->reimbursement !== null && $locked->reimbursement->payout_status === ReimbursementPayoutStatus::Unpaid) {
                $locked->reimbursement->update([
                    'payout_status' => ReimbursementPayoutStatus::Cancelled,
                ]);
            }

            if ($locked->type === TransactionType::Reimbursement && $locked->parent_transaction_id !== null) {
                $parentReimbursement = Reimbursement::query()
                    ->where('payout_transaction_id', $locked->id)
                    ->lockForUpdate()
                    ->first();

                if ($parentReimbursement !== null) {
                    $parentReimbursement->update([
                        'payout_status' => ReimbursementPayoutStatus::Unpaid,
                        'payout_transaction_id' => null,
                        'paid_by' => null,
                        'paid_at' => null,
                        'payout_cash_account_id' => null,
                        'payout_method' => null,
                        'payout_notes' => null,
                    ]);

                    $locked->parentTransaction?->update([
                        'status' => TransactionStatus::Approved,
                    ]);
                }
            }

            $locked->update([
                'status' => TransactionStatus::Cancelled,
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => $cleanReason,
            ]);

            $this->activityLogger->log(
                group: $locked->group,
                actor: $actor,
                action: 'transaction.reversed',
                description: "Membatalkan (reversal) {$locked->reference_code} ({$locked->title}): {$cleanReason}",
                subject: $locked,
            );

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function storeAttachments(Group $group, Transaction|Reimbursement $attachable, User $uploader, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $storedPath = $file->store("attachments/group-{$group->id}", 'local');

            Attachment::query()->create([
                'group_id' => $group->id,
                'attachable_type' => $attachable->getMorphClass(),
                'attachable_id' => $attachable->getKey(),
                'uploaded_by' => $uploader->id,
                'disk' => 'local',
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'file_size' => $file->getSize() ?: 0,
            ]);
        }
    }

    private function resolveCashAccount(Group $group, User $actor, ?int $cashAccountId): CashAccount
    {
        if ($cashAccountId !== null) {
            $account = $group->cashAccounts()->whereKey($cashAccountId)->where('is_active', true)->first();

            if ($account !== null) {
                return $account;
            }

            throw new DomainException('Akun kas yang dipilih tidak ditemukan pada grup ini.');
        }

        $default = $group->cashAccounts()->where('is_active', true)->orderByDesc('is_default')->first();

        if ($default !== null) {
            return $default;
        }

        return $this->ledgerService->createCashAccount(
            group: $group,
            actor: $actor,
            name: 'Kas Utama',
            accountType: 'cash',
            openingBalance: 0.0,
            isDefault: true,
        );
    }

    private function generateReferenceCode(TransactionType $type): string
    {
        $prefix = match ($type) {
            TransactionType::Income => 'INC',
            TransactionType::Expense => 'EXP',
            TransactionType::Contribution => 'CTR',
            TransactionType::Reimbursement => 'RMB',
            TransactionType::Settlement => 'STL',
            TransactionType::Adjustment => 'ADJ',
        };

        do {
            $code = $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Transaction::query()->where('reference_code', $code)->exists());

        return $code;
    }

    private function notifyManagers(Group $group, User $actor, object $notification): void
    {
        $managers = $group->users()
            ->wherePivotIn('role', [GroupRole::Owner->value, GroupRole::Treasurer->value])
            ->where('users.id', '!=', $actor->id)
            ->get();

        foreach ($managers as $manager) {
            $manager->notify($notification);
        }
    }
}
