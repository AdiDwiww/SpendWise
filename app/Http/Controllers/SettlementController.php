<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transaction\StoreSettlementRequest;
use App\Models\Group;
use App\Models\TransactionSplit;
use App\Services\SplitCalculationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class SettlementController extends Controller
{
    public function __construct(private SplitCalculationService $splitService) {}

    public function store(StoreSettlementRequest $request, Group $group, TransactionSplit $split): RedirectResponse
    {
        $split->loadMissing('transaction');

        if ((int) $split->transaction->group_id !== (int) $group->id) {
            abort(404);
        }

        $actor = $request->user();
        $role = $actor->roleInGroup($group);

        $isAuthorized = ($role !== null && $role->canManageFinances())
            || (int) $split->user_id === (int) $actor->id
            || ($split->owed_to_user_id !== null && (int) $split->owed_to_user_id === (int) $actor->id);

        if (! $isAuthorized) {
            abort(403, 'Anda tidak berwenang mencatat pelunasan untuk bagian tagihan ini.');
        }

        try {
            $this->splitService->recordSettlement(
                group: $group,
                split: $split,
                actor: $actor,
                amount: (float) $request->input('amount'),
                paymentMethod: $request->string('payment_method')->toString(),
                paymentDate: $request->string('payment_date')->toString(),
                notes: $request->input('notes'),
            );

            return back()->with('success', 'Pelunasan split bill berhasil dicatat.');
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
