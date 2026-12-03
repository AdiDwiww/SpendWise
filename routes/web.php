<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupJoinController;
use App\Http\Controllers\GroupMemberController;
use App\Http\Controllers\GroupSettingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReimbursementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SplitBillController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'createLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/media/avatars/{user}', [MediaController::class, 'avatar'])->name('media.avatar');
    Route::get('/media/group-photos/{group}', [MediaController::class, 'groupPhoto'])->name('media.group-photo');

    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/create', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');

    Route::get('/groups/join', [GroupJoinController::class, 'create'])->name('groups.join.create');
    Route::post('/groups/join', [GroupJoinController::class, 'store'])->name('groups.join.store');
    Route::get('/invitations/{token}/accept', [GroupJoinController::class, 'acceptToken'])->name('groups.invitations.accept');

    Route::prefix('/groups/{group}')
        ->name('groups.')
        ->middleware('group.member')
        ->group(function (): void {
            Route::get('/', [GroupController::class, 'show'])->name('show');
            Route::put('/', [GroupController::class, 'update'])->name('update');
            Route::delete('/', [GroupController::class, 'destroy'])->name('destroy');
            Route::post('/archive', [GroupController::class, 'archive'])->name('archive');
            Route::post('/unarchive', [GroupController::class, 'unarchive'])->name('unarchive');

            Route::get('/settings', [GroupSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [GroupSettingController::class, 'update'])->name('settings.update');

            Route::get('/members', [GroupMemberController::class, 'index'])->name('members.index');
            Route::delete('/members/{member}', [GroupMemberController::class, 'destroy'])->name('members.destroy');

            Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
            Route::get('/transactions/create', [TransactionController::class, 'create'])
                ->middleware('group.active')
                ->name('transactions.create');
            Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

            Route::get('/splits', [SplitBillController::class, 'index'])->name('splits.index');
            Route::get('/reimbursements', [ReimbursementController::class, 'index'])->name('reimbursements.index');
            Route::get('/cash', [CashAccountController::class, 'index'])->name('cash.index');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
            Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

            Route::get('/attachments/{attachment}', [MediaController::class, 'attachment'])->name('attachments.show');

            Route::middleware('group.active')->group(function (): void {
                Route::post('/members/invite', [GroupMemberController::class, 'invite'])->name('members.invite');
                Route::post('/members/regenerate-code', [GroupMemberController::class, 'regenerateCode'])->name('members.regenerate-code');
                Route::patch('/members/{member}/role', [GroupMemberController::class, 'updateRole'])->name('members.role');

                Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
                Route::post('/transactions/{transaction}/approve', [TransactionController::class, 'approve'])->name('transactions.approve');
                Route::post('/transactions/{transaction}/reject', [TransactionController::class, 'reject'])->name('transactions.reject');
                Route::post('/transactions/{transaction}/reverse', [TransactionController::class, 'reverse'])->name('transactions.reverse');

                Route::post('/splits/from-transaction', [SplitBillController::class, 'storeFromTransaction'])->name('splits.from-transaction');
                Route::post('/splits/{split}/settle', [SettlementController::class, 'store'])->name('splits.settle');

                Route::post('/reimbursements/from-transaction', [ReimbursementController::class, 'storeFromTransaction'])->name('reimbursements.from-transaction');
                Route::post('/reimbursements/{reimbursement}/approve', [ReimbursementController::class, 'approve'])->name('reimbursements.approve');
                Route::post('/reimbursements/{reimbursement}/reject', [ReimbursementController::class, 'reject'])->name('reimbursements.reject');
                Route::post('/reimbursements/{reimbursement}/pay', [ReimbursementController::class, 'pay'])->name('reimbursements.pay');

                Route::post('/cash/accounts', [CashAccountController::class, 'store'])->name('cash.accounts.store');
            });
        });
});
