<?php

namespace App\Providers;

use App\Models\CashAccount;
use App\Models\Group;
use App\Models\Reimbursement;
use App\Models\Transaction;
use App\Policies\CashAccountPolicy;
use App\Policies\GroupPolicy;
use App\Policies\ReimbursementPolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes();

        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(Reimbursement::class, ReimbursementPolicy::class);
        Gate::policy(CashAccount::class, CashAccountPolicy::class);
    }
}
