<?php

namespace App\Services;

use App\Enums\FundingSource;
use App\Enums\SplitMethod;
use App\Enums\SplitStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionParticipant;
use App\Models\TransactionSplit;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SplitCalculationService
{
    public function __construct(
        private ActivityLogger $activityLogger,
    ) {}

    /**
     * Calculate exact split amounts summing strictly to $totalAmount using integer cents
     * and the Largest Remainder Method (Hamilton) so no Rupiah/cent is lost or duplicated.
     *
     * @param  array<int, array{user_id: int, value?: float|int|string|null}>  $participants
     * @return array<int, array{user_id: int, amount: string, split_method_value: ?float}>
     */
    public function calculate(float $totalAmount, SplitMethod $method, array $participants): array
    {
        $totalCents = Money::toCents($totalAmount);

        if ($totalCents <= 0) {
            throw new InvalidArgumentException('Total tagihan untuk split bill harus lebih besar dari nol.');
        }

        if ($method === SplitMethod::None) {
            return [];
        }

        $normalized = collect($participants)
            ->filter(fn (array $item): bool => isset($item['user_id']) && (int) $item['user_id'] > 0)
            ->unique('user_id')
            ->values();

        if ($normalized->isEmpty()) {
            throw new InvalidArgumentException('Pilih minimal satu anggota yang terlibat dalam split bill.');
        }

        return match ($method) {
            SplitMethod::Equal => $this->calculateEqual($totalCents, $normalized),
            SplitMethod::Custom => $this->calculateCustom($totalCents, $normalized),
            SplitMethod::Percentage => $this->calculateProportional($totalCents, $normalized, true),
            SplitMethod::Shares => $this->calculateProportional($totalCents, $normalized, false),
            SplitMethod::None => [],
        };
    }

    /**
     * @param  Collection<int, array{user_id: int, value?: float|int|string|null}>  $participants
     * @return array<int, array{user_id: int, amount: string, split_method_value: ?float}>
     */
    private function calculateEqual(int $totalCents, Collection $participants): array
    {
        $count = $participants->count();
        $base = intdiv($totalCents, $count);
        $remainder = $totalCents % $count;

        $results = [];

        foreach ($participants as $index => $participant) {
            $cents = $base + ($index < $remainder ? 1 : 0);
            $results[] = [
                'user_id' => (int) $participant['user_id'],
                'amount' => Money::fromCents($cents),
                'split_method_value' => null,
            ];
        }

        return $results;
    }

    /**
     * @param  Collection<int, array{user_id: int, value?: float|int|string|null}>  $participants
     * @return array<int, array{user_id: int, amount: string, split_method_value: ?float}>
     */
    private function calculateCustom(int $totalCents, Collection $participants): array
    {
        $sumCents = 0;
        $results = [];

        foreach ($participants as $participant) {
            $rawValue = (float) ($participant['value'] ?? 0);

            if ($rawValue < 0) {
                throw new DomainException('Nominal pembagian per anggota tidak boleh bernilai negatif.');
            }

            $cents = Money::toCents($rawValue);
            $sumCents += $cents;

            $results[] = [
                'user_id' => (int) $participant['user_id'],
                'amount' => Money::fromCents($cents),
                'split_method_value' => $rawValue,
            ];
        }

        if ($sumCents !== $totalCents) {
            throw new DomainException(
                'Total nominal pembagian kustom ('.Money::format($sumCents / 100).') harus sama persis dengan total transaksi ('.Money::format($totalCents / 100).').'
            );
        }

        return $results;
    }

    /**
     * @param  Collection<int, array{user_id: int, value?: float|int|string|null}>  $participants
     * @return array<int, array{user_id: int, amount: string, split_method_value: ?float}>
     */
    private function calculateProportional(int $totalCents, Collection $participants, bool $isPercentage): array
    {
        $weights = [];
        $totalWeight = 0.0;

        foreach ($participants as $participant) {
            $weight = (float) ($participant['value'] ?? 0);

            if ($weight < 0) {
                throw new DomainException('Nilai persentase atau share tidak boleh negatif.');
            }

            $weights[] = [
                'user_id' => (int) $participant['user_id'],
                'weight' => $weight,
            ];
            $totalWeight += $weight;
        }

        if ($isPercentage) {
            if (abs($totalWeight - 100.0) > 0.01) {
                throw new DomainException('Total persentase pembagian harus tepat 100%. Saat ini: '.number_format($totalWeight, 2).'%.');
            }
        } elseif ($totalWeight <= 0) {
            throw new DomainException('Total share pembagian harus lebih besar dari nol.');
        }

        $allocated = [];
        $allocatedSum = 0;

        foreach ($weights as $index => $item) {
            $exact = ($totalCents * $item['weight']) / $totalWeight;
            $floor = (int) floor($exact);
            $allocated[] = [
                'index' => $index,
                'user_id' => $item['user_id'],
                'weight' => $item['weight'],
                'cents' => $floor,
                'fraction' => $exact - $floor,
            ];
            $allocatedSum += $floor;
        }

        $remainder = $totalCents - $allocatedSum;

        if ($remainder > 0) {
            usort($allocated, fn (array $a, array $b): int => $b['fraction'] <=> $a['fraction']);

            for ($i = 0; $i < $remainder; $i++) {
                $allocated[$i]['cents']++;
            }

            usort($allocated, fn (array $a, array $b): int => $a['index'] <=> $b['index']);
        }

        return array_map(fn (array $item): array => [
            'user_id' => $item['user_id'],
            'amount' => Money::fromCents($item['cents']),
            'split_method_value' => $item['weight'],
        ], $allocated);
    }

    /**
     * @param  array<int, array{user_id: int, value?: float|int|string|null}>  $participants
     * @return Collection<int, TransactionSplit>
     */
    public function attachSplitsToTransaction(Transaction $transaction, SplitMethod $method, array $participants): Collection
    {
        if ($method === SplitMethod::None) {
            return collect();
        }

        $calculated = $this->calculate((float) $transaction->amount, $method, $participants);
        $paidByGroupCash = $transaction->funding_source === FundingSource::GroupCash;
        $payerId = $transaction->paid_by;

        if (! $paidByGroupCash && $payerId !== null) {
            TransactionParticipant::query()->updateOrCreate(
                [
                    'transaction_id' => $transaction->id,
                    'user_id' => $payerId,
                    'role' => 'payer',
                ],
            );
        }

        $splits = collect();

        foreach ($calculated as $row) {
            TransactionParticipant::query()->updateOrCreate([
                'transaction_id' => $transaction->id,
                'user_id' => $row['user_id'],
                'role' => 'participant',
            ]);

            $isSelfPaid = $paidByGroupCash || ($payerId !== null && (int) $row['user_id'] === (int) $payerId);

            $split = TransactionSplit::query()->create([
                'transaction_id' => $transaction->id,
                'user_id' => $row['user_id'],
                'owed_to_user_id' => $paidByGroupCash ? null : $payerId,
                'split_method_value' => $row['split_method_value'],
                'amount' => $row['amount'],
                'paid_amount' => $isSelfPaid ? $row['amount'] : '0.00',
                'status' => $isSelfPaid ? SplitStatus::SettledSelf : SplitStatus::Unpaid,
                'settled_at' => $isSelfPaid ? now() : null,
            ]);

            $splits->push($split);
        }

        return $splits;
    }

    /**
     * @param  array<int, array{user_id: int, value?: float|int|string|null}>  $participants
     */
    public function convertTransactionToSplit(
        Group $group,
        Transaction $transaction,
        User $actor,
        SplitMethod $method,
        array $participants,
    ): Transaction {
        return DB::transaction(function () use ($group, $transaction, $actor, $method, $participants): Transaction {
            $locked = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->group_id !== (int) $group->id) {
                throw new DomainException('Transaksi tidak berasal dari grup ini.');
            }

            if ((int) $locked->created_by !== (int) $actor->id) {
                throw new DomainException('Anda hanya dapat membagi transaksi yang Anda buat sendiri.');
            }

            if ($locked->type !== TransactionType::Expense) {
                throw new DomainException('Hanya transaksi pengeluaran yang dapat dibagi menjadi split bill.');
            }

            if (in_array($locked->status, [TransactionStatus::Rejected, TransactionStatus::Cancelled], true)) {
                throw new DomainException('Transaksi yang ditolak atau dibatalkan tidak dapat di-split.');
            }

            if ($locked->split_method !== SplitMethod::None || $locked->splits()->exists()) {
                throw new DomainException('Transaksi ini sudah memiliki pembagian split bill.');
            }

            if ($method === SplitMethod::None) {
                throw new InvalidArgumentException('Pilih metode pembagian split bill terlebih dahulu.');
            }

            if ($locked->funding_source !== FundingSource::GroupCash && $locked->paid_by === null) {
                $locked->paid_by = $locked->created_by;
            }

            $locked->update([
                'split_method' => $method,
                'paid_by' => $locked->paid_by,
            ]);

            $this->attachSplitsToTransaction($locked, $method, $participants);

            $this->activityLogger->log(
                group: $group,
                actor: $actor,
                action: 'split.converted',
                description: "Membagi tagihan {$locked->title} (".Money::format($locked->amount, $group->currency).") dengan metode {$method->label()}",
                subject: $locked,
            );

            return $locked->fresh(['splits']) ?? $locked;
        });
    }

    public function recordSettlement(
        Group $group,
        TransactionSplit $split,
        User $actor,
        float $amount,
        string $paymentMethod,
        string $paymentDate,
        ?string $notes = null,
    ): Payment {
        return DB::transaction(function () use ($group, $split, $actor, $amount, $paymentMethod, $paymentDate, $notes): Payment {
            $lockedSplit = TransactionSplit::query()
                ->with(['transaction', 'user', 'owedToUser'])
                ->whereKey($split->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedSplit->transaction->group_id !== (int) $group->id) {
                throw new DomainException('Data split bill tidak berasal dari grup ini.');
            }

            if (! $lockedSplit->transaction->status->countsTowardExpense()) {
                throw new DomainException('Tagihan split belum disetujui atau sudah dibatalkan.');
            }

            if (in_array($lockedSplit->status, [SplitStatus::Paid, SplitStatus::SettledSelf], true)) {
                throw new DomainException('Bagian tagihan ini sudah lunas.');
            }

            $payCents = Money::toCents($amount);
            $remainingCents = Money::toCents($lockedSplit->amount) - Money::toCents($lockedSplit->paid_amount);

            if ($payCents <= 0) {
                throw new InvalidArgumentException('Nominal pelunasan harus lebih besar dari nol.');
            }

            if ($payCents > $remainingCents) {
                throw new DomainException(
                    'Nominal pelunasan melebihi sisa kewajiban ('.Money::format($remainingCents / 100, $group->currency).').'
                );
            }

            $settlementTxn = Transaction::query()->create([
                'group_id' => $group->id,
                'category_id' => $lockedSplit->transaction->category_id,
                'created_by' => $actor->id,
                'paid_by' => $lockedSplit->user_id,
                'parent_transaction_id' => $lockedSplit->transaction_id,
                'reference_code' => 'STL-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'type' => TransactionType::Settlement,
                'title' => "Pelunasan: {$lockedSplit->transaction->title}",
                'description' => "Pembayaran bagian oleh {$lockedSplit->user->name}",
                'amount' => Money::fromCents($payCents),
                'funding_source' => FundingSource::PersonalMoney,
                'split_method' => SplitMethod::None,
                'transaction_date' => $paymentDate,
                'status' => TransactionStatus::Paid,
                'notes' => $notes,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $payment = Payment::query()->create([
                'group_id' => $group->id,
                'transaction_id' => $settlementTxn->id,
                'transaction_split_id' => $lockedSplit->id,
                'payer_id' => $lockedSplit->user_id,
                'payee_id' => $lockedSplit->owed_to_user_id,
                'amount' => Money::fromCents($payCents),
                'payment_method' => $paymentMethod,
                'payment_date' => $paymentDate,
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
                'notes' => $notes,
            ]);

            $newPaidCents = Money::toCents($lockedSplit->paid_amount) + $payCents;
            $isFullyPaid = $newPaidCents >= Money::toCents($lockedSplit->amount);

            $lockedSplit->update([
                'paid_amount' => Money::fromCents($newPaidCents),
                'status' => $isFullyPaid ? SplitStatus::Paid : SplitStatus::Partial,
                'settled_at' => $isFullyPaid ? now() : null,
            ]);

            $payeeName = $lockedSplit->owedToUser?->name ?? 'Kas Grup';
            $this->activityLogger->log(
                group: $group,
                actor: $actor,
                action: 'split.settled',
                description: "{$lockedSplit->user->name} membayar ".Money::format($payCents / 100, $group->currency)." kepada {$payeeName} untuk {$lockedSplit->transaction->title}",
                subject: $payment,
            );

            return $payment;
        });
    }

    /**
     * Compute per-member split summary and pairwise debts inside a group.
     *
     * @return array{
     *     members: array<int, array{user: User, paid_upfront: float, share_total: float, receivable: float, payable: float, net_balance: float}>,
     *     debts: array<int, array{from_user: User, to_user: User, amount: float}>
     * }
     */
    public function getGroupSplitSummary(Group $group): array
    {
        $members = $group->users()->get()->keyBy('id');

        $summary = [];

        foreach ($members as $userId => $user) {
            $summary[$userId] = [
                'user' => $user,
                'paid_upfront' => 0.0,
                'share_total' => 0.0,
                'receivable' => 0.0,
                'payable' => 0.0,
                'net_balance' => 0.0,
            ];
        }

        $splitTransactions = $group->transactions()
            ->countableExpenses()
            ->where('split_method', '!=', SplitMethod::None->value)
            ->with(['splits.user', 'splits.owedToUser', 'payer'])
            ->get();

        $pairwiseCents = [];

        foreach ($splitTransactions as $transaction) {
            if ($transaction->funding_source !== FundingSource::GroupCash && $transaction->paid_by !== null) {
                $payerId = (int) $transaction->paid_by;

                if (isset($summary[$payerId])) {
                    $summary[$payerId]['paid_upfront'] += (float) $transaction->amount;
                }
            }

            foreach ($transaction->splits as $split) {
                $memberId = (int) $split->user_id;
                $owedToId = $split->owed_to_user_id !== null ? (int) $split->owed_to_user_id : null;

                if (isset($summary[$memberId])) {
                    $summary[$memberId]['share_total'] += (float) $split->amount;
                }

                if ($owedToId !== null && $owedToId !== $memberId) {
                    $remainingCents = max(0, Money::toCents($split->amount) - Money::toCents($split->paid_amount));

                    if ($remainingCents > 0) {
                        if (isset($summary[$memberId])) {
                            $summary[$memberId]['payable'] += $remainingCents / 100;
                        }

                        if (isset($summary[$owedToId])) {
                            $summary[$owedToId]['receivable'] += $remainingCents / 100;
                        }

                        $key = "{$memberId}->{$owedToId}";
                        $pairwiseCents[$key] = ($pairwiseCents[$key] ?? 0) + $remainingCents;
                    }
                }
            }
        }

        foreach ($summary as &$item) {
            $item['net_balance'] = round($item['receivable'] - $item['payable'], 2);
        }
        unset($item);

        // Net opposing edges between pairs of users (if A owes B 50k and B owes A 20k => A owes B 30k)
        $netDebts = [];
        $visitedPairs = [];

        foreach ($pairwiseCents as $key => $cents) {
            [$fromId, $toId] = array_map('intval', explode('->', $key));
            $pairKey = min($fromId, $toId).'-'.max($fromId, $toId);

            if (isset($visitedPairs[$pairKey])) {
                continue;
            }

            $visitedPairs[$pairKey] = true;
            $forward = $pairwiseCents["{$fromId}->{$toId}"] ?? 0;
            $reverse = $pairwiseCents["{$toId}->{$fromId}"] ?? 0;
            $diff = $forward - $reverse;

            if ($diff > 0 && isset($members[$fromId], $members[$toId])) {
                $netDebts[] = [
                    'from_user' => $members[$fromId],
                    'to_user' => $members[$toId],
                    'amount' => $diff / 100,
                ];
            } elseif ($diff < 0 && isset($members[$fromId], $members[$toId])) {
                $netDebts[] = [
                    'from_user' => $members[$toId],
                    'to_user' => $members[$fromId],
                    'amount' => abs($diff) / 100,
                ];
            }
        }

        return [
            'members' => array_values($summary),
            'debts' => $netDebts,
        ];
    }
}
