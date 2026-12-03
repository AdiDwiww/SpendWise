<?php

namespace App\Models;

use App\Enums\SplitStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'transaction_id',
    'user_id',
    'owed_to_user_id',
    'split_method_value',
    'amount',
    'paid_amount',
    'status',
    'settled_at',
])]
class TransactionSplit extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'split_method_value' => 'decimal:4',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'status' => SplitStatus::class,
            'settled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Transaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owed_to_user_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }
}
