<?php

namespace App\Http\Controllers;

use App\Enums\DurationType;
use App\Enums\FinancialMode;
use App\Enums\GroupType;
use App\Enums\SplitMethod;
use App\Http\Requests\Group\UpdateGroupSettingsRequest;
use App\Models\Group;
use App\Notifications\GroupSettingsUpdatedNotification;
use App\Services\ActivityLogger;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GroupSettingController extends Controller
{
    public function __construct(
        private LedgerService $ledgerService,
        private ActivityLogger $activityLogger,
    ) {}

    public function edit(Request $request, Group $group): View
    {
        Gate::authorize('view', $group);

        return view('groups.settings', [
            'group' => $group->load('settings'),
            'groupTypes' => GroupType::cases(),
            'financialModes' => FinancialMode::cases(),
            'durationTypes' => DurationType::cases(),
            'splitMethods' => array_filter(SplitMethod::cases(), fn (SplitMethod $m): bool => $m !== SplitMethod::None),
            'role' => $request->user()->roleInGroup($group),
            'hasTransactions' => $group->transactions()->exists(),
        ]);
    }

    public function update(UpdateGroupSettingsRequest $request, Group $group): RedirectResponse
    {
        Gate::authorize('manageSettings', $group);

        $actor = $request->user();
        $mode = FinancialMode::from($request->string('financial_mode')->toString());

        DB::transaction(function () use ($request, $group, $actor, $mode): void {
            $group->update(['financial_mode' => $mode]);

            $enableCash = $request->boolean('enable_cash_management');

            $group->settings()->updateOrCreate(
                ['group_id' => $group->id],
                [
                    'allow_member_create_expense' => $request->boolean('allow_member_create_expense'),
                    'require_expense_approval' => $request->boolean('require_expense_approval'),
                    'allow_member_invite' => $request->boolean('allow_member_invite'),
                    'enable_split_bill' => $request->boolean('enable_split_bill'),
                    'enable_reimbursement' => $request->boolean('enable_reimbursement'),
                    'enable_cash_management' => $enableCash,
                    'allow_negative_cash' => $request->boolean('allow_negative_cash'),
                    'default_split_method' => $request->string('default_split_method')->toString(),
                ],
            );

            if ($enableCash && ! $group->cashAccounts()->exists()) {
                $this->ledgerService->createCashAccount(
                    group: $group,
                    actor: $actor,
                    name: 'Kas Utama',
                    accountType: 'cash',
                    openingBalance: 0.0,
                    isDefault: true,
                );
            }

            $summary = "Mode: {$mode->label()}";

            $this->activityLogger->log(
                group: $group,
                actor: $actor,
                action: 'group.settings_updated',
                description: "Memperbarui pengaturan keuangan grup ({$summary})",
                subject: $group,
            );

            $members = $group->users()->where('users.id', '!=', $actor->id)->get();
            foreach ($members as $member) {
                $member->notify(new GroupSettingsUpdatedNotification($group, $actor, $summary));
            }
        });

        return back()->with('success', 'Pengaturan fitur dan hak akses grup berhasil disimpan.');
    }
}
