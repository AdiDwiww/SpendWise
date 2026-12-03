<?php

namespace App\Services;

use App\Enums\CashMovementDirection;
use App\Enums\CashMovementType;
use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Group;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LedgerService
{
    public function __construct(
        private ActivityLogger $activityLogger,
    ) {}

    public function createCashAccount(
        Group $group,
        User $actor,
        string $name,
        string $accountType,
        float $openingBalance = 0.0,
        bool $isDefault = false,
    ): CashAccount {
        return DB::transaction(function () use ($group, $actor, $name, $accountType, $openingBalance, $isDefault): CashAccount {
            if ($openingBalance < 0) {
                throw new InvalidArgumentException('Saldo awal tidak boleh bernilai negatif.');
            }

            if ($isDefault) {
                $group->cashAccounts()->update(['is_default' => false]);
            }

            $account = CashAccount::query()->create([
                'group_id' => $group->id,
                'name' => $name,
                'account_type' => $accountType,
                'opening_balance' => Money::fromCents(Money::toCents($openingBalance)),
                'current_balance' => '0.00',
                'is_default' => $isDefault || ! $group->cashAccounts()->exists(),
                'is_active' => true,
            ]);

            if ($openingBalance > 0) {
                $this->recordMovement(
                    account: $account,
                    actor: $actor,
                    direction: CashMovementDirection::In,
                    amount: $openingBalance,
                    movementType: CashMovementType::OpeningBalance,
                    transaction: null,
                    reason: "Saldo awal akun {$name}",
                );
            }

            $this->activityLogger->log(
                group: $group,
                actor: $actor,
                action: 'cash_account.created',
                description: "Membuat akun kas {$name}",
                subject: $account,
                metadata: ['opening_balance' => $openingBalance],
            );

            return $account->fresh() ?? $account;
        });
    }

    public function recordMovement(
        CashAccount $account,
        User $actor,
        CashMovementDirection $direction,
        float $amount,
        CashMovementType $movementType,
        ?Transaction $transaction = null,
        ?string $reason = null,
    ): CashMovement {
        return DB::transaction(function () use ($account, $actor, $direction, $amount, $movementType, $transaction, $reason): CashMovement {
            $amountCents = Money::toCents($amount);

            if ($amountCents <= 0) {
                throw new InvalidArgumentException('Nominal mutasi kas harus lebih besar dari nol.');
            }

            $lockedAccount = CashAccount::query()
                ->with('group.settings')
                ->whereKey($account->id)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBeforeCents = Money::toCents($lockedAccount->current_balance);
            $balanceAfterCents = $direction === CashMovementDirection::In
                ? $balanceBeforeCents + $amountCents
                : $balanceBeforeCents - $amountCents;

            $allowNegative = (bool) ($lockedAccount->group->settings?->allow_negative_cash ?? false);

            if ($direction === CashMovementDirection::Out && $balanceAfterCents < 0 && ! $allowNegative) {
                throw new DomainException(
                    "Saldo akun kas \"{$lockedAccount->name}\" tidak mencukupi (tersedia: ".Money::format($lockedAccount->current_balance, $lockedAccount->group->currency).').'
                );
            }

            $lockedAccount->update([
                'current_balance' => Money::fromCents($balanceAfterCents),
            ]);

            return CashMovement::query()->create([
                'group_id' => $lockedAccount->group_id,
                'cash_account_id' => $lockedAccount->id,
                'transaction_id' => $transaction?->id,
                'created_by' => $actor->id,
                'direction' => $direction,
                'amount' => Money::fromCents($amountCents),
                'balance_before' => Money::fromCents($balanceBeforeCents),
                'balance_after' => Money::fromCents($balanceAfterCents),
                'movement_type' => $movementType,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);
        });
    }
}
