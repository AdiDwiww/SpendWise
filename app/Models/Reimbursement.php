<?php

namespace App\Models;

use App\Enums\ReimbursementApprovalStatus;
use App\Enums\ReimbursementPayoutStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'group_id',
    'transaction_id',
    'payout_transaction_id',
    'requested_by',
    'amount',
    'approval_status',
    'payout_status',
    'approved_by',
    'approved_at',
    'rejection_reason',
    'paid_by',
    'paid_at',
    'payout_cash_account_id',
    'payout_method',
    'payout_notes',
])]
class Reimbursement extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approval_status' => ReimbursementApprovalStatus::class,
            'payout_status' => ReimbursementPayoutStatus::class,
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsTo<Transaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /** @return BelongsTo<Transaction, $this> */
    public function payoutTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'payout_transaction_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return BelongsTo<CashAccount, $this> */
    public function payoutCashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'payout_cash_account_id');
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function canBeApproved(): bool
    {
        return $this->approval_status === ReimbursementApprovalStatus::Pending;
    }

    public function canBePaid(): bool
    {
        return $this->approval_status === ReimbursementApprovalStatus::Approved
            && $this->payout_status === ReimbursementPayoutStatus::Unpaid;
    }
}
