<?php

namespace App\Models;

use App\Enums\FundingSource;
use App\Enums\SplitMethod;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'group_id',
    'category_id',
    'cash_account_id',
    'created_by',
    'paid_by',
    'parent_transaction_id',
    'reference_code',
    'type',
    'title',
    'description',
    'amount',
    'adjustment_direction',
    'funding_source',
    'split_method',
    'transaction_date',
    'status',
    'notes',
    'approved_by',
    'approved_at',
    'rejected_reason',
    'reversed_by',
    'reversed_at',
    'reversal_reason',
])]
class Transaction extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'funding_source' => FundingSource::class,
            'split_method' => SplitMethod::class,
            'status' => TransactionStatus::class,
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'approved_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<CashAccount, $this> */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    /** @return BelongsTo<Transaction, $this> */
    public function parentTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'parent_transaction_id');
    }

    /** @return HasMany<Transaction, $this> */
    public function childTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'parent_transaction_id');
    }

    /** @return HasMany<TransactionParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(TransactionParticipant::class);
    }

    /** @return HasMany<TransactionSplit, $this> */
    public function splits(): HasMany
    {
        return $this->hasMany(TransactionSplit::class);
    }

    /** @return HasOne<Reimbursement, $this> */
    public function reimbursement(): HasOne
    {
        return $this->hasOne(Reimbursement::class, 'transaction_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<CashMovement, $this> */
    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeForGroup(Builder $query, int $groupId): Builder
    {
        return $query->where('group_id', $groupId);
    }

    /**
     * Only recognized expenses (excludes pending, rejected, cancelled, and cash settlements).
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeCountableExpenses(Builder $query): Builder
    {
        return $query
            ->where('type', TransactionType::Expense->value)
            ->whereIn('status', [
                TransactionStatus::Approved->value,
                TransactionStatus::Paid->value,
                TransactionStatus::Reimbursed->value,
            ]);
    }

    /**
     * Only recognized cash inflows (income & member contributions).
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeCountableIncomes(Builder $query): Builder
    {
        return $query
            ->whereIn('type', [
                TransactionType::Income->value,
                TransactionType::Contribution->value,
            ])
            ->whereIn('status', [
                TransactionStatus::Approved->value,
                TransactionStatus::Paid->value,
            ]);
    }
}
