@extends('layouts.app')

@section('title', $group->name.' — SpendWise')
@section('page_title', $group->name)

@section('content')
@php
    $settings = $group->settings;
    $hasCash = $settings?->enable_cash_management ?? false;
    $hasSplit = $settings?->enable_split_bill ?? false;
    $hasReimburse = $settings?->enable_reimbursement ?? false;
    $totalSplitOwed = collect($report['splitSummary']['debts'])->sum('amount');
    $pendingApprovalCount = $report['pendingApprovalReimbursements']->count();
    $unpaidReimbCount = $report['unpaidReimbursements']->count();
@endphp

<x-group-header :group="$group" active="overview" :role="$role" />

<div class="space-y-6">
    <!-- Action Needed Callout (shown only when there is pending work) -->
    @if ($role?->canManageFinances() && ($pendingApprovalCount > 0 || $unpaidReimbCount > 0))
        <div class="rounded-2xl bg-[#111214] text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-[#D4F542] shrink-0"></span>
                <span>
                    Ada
                    @if ($pendingApprovalCount > 0) <strong>{{ $pendingApprovalCount }} pengajuan menunggu persetujuan</strong> @endif
                    @if ($pendingApprovalCount > 0 && $unpaidReimbCount > 0) dan @endif
                    @if ($unpaidReimbCount > 0) <strong>{{ $unpaidReimbCount }} reimbursement siap dicairkan</strong> @endif
                </span>
            </div>
            <a href="{{ route('groups.reimbursements.index', $group) }}" class="rounded-full bg-[#D4F542] text-[#111214] px-4 py-1.5 text-xs font-extrabold">
                Tinjau Sekarang →
            </a>
        </div>
    @endif

    <!-- 3 Calm Primary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-bento-card variant="lime" class="flex flex-col justify-between">
            @if ($hasCash)
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Saldo Kas Aktual</span>
                    <p class="text-3xl font-extrabold tabular-nums mt-3">{{ \App\Support\Money::format($report['cashBalance'], $group->currency) }}</p>
                    <p class="text-xs text-[#111214]/75 mt-1">Total pemasukan: {{ \App\Support\Money::format($report['totalIncome'], $group->currency) }}</p>
                </div>
            @else
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Total Pengeluaran</span>
                    <p class="text-3xl font-extrabold tabular-nums mt-3">{{ \App\Support\Money::format($report['totalExpense'], $group->currency) }}</p>
                    <p class="text-xs text-[#111214]/75 mt-1">{{ $report['transactionCount'] }} transaksi tercatat</p>
                </div>
            @endif

            @if ($report['budgetAmount'] !== null)
                <div class="pt-4 mt-4 border-t border-[#111214]/15">
                    <x-progress-capsule
                        :percent="$report['budgetPercent']"
                        :label-left="'Terpakai '.number_format($report['budgetPercent'], 0).'%'"
                        :label-right="'Sisa '.\App\Support\Money::formatCompact($report['budgetRemaining'], $group->currency)"
                    />
                </div>
            @endif
        </x-bento-card>

        <x-bento-card variant="obsidian" class="flex flex-col justify-between">
            @if ($hasReimburse)
                <div>
                    <span class="text-xs font-semibold text-neutral-400">Dana Harus Diganti (Reimburse)</span>
                    <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2 text-[#D4F542]">
                        {{ \App\Support\Money::format($report['unpaidReimbursementTotal'], $group->currency) }}
                    </p>
                    <p class="text-xs text-neutral-400 mt-1">{{ $unpaidReimbCount }} item disetujui, menunggu pencairan</p>
                </div>
                <a href="{{ route('groups.reimbursements.index', $group) }}" class="mt-4 inline-flex items-center text-xs font-bold text-white hover:text-[#D4F542]">
                    Buka Reimbursement →
                </a>
            @else
                <div>
                    <span class="text-xs font-semibold text-neutral-400">Tagihan Split Belum Lunas</span>
                    <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2 text-[#D4F542]">
                        {{ \App\Support\Money::format($totalSplitOwed, $group->currency) }}
                    </p>
                    <p class="text-xs text-neutral-400 mt-1">{{ count($report['splitSummary']['debts']) }} kewajiban antaranggota</p>
                </div>
                <a href="{{ route('groups.splits.index', $group) }}" class="mt-4 inline-flex items-center text-xs font-bold text-white hover:text-[#D4F542]">
                    Lihat Detail Split →
                </a>
            @endif
        </x-bento-card>

        <x-bento-card class="flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold text-neutral-500">{{ $hasCash ? 'Total Pengeluaran Valid' : 'Sisa Tagihan Split' }}</span>
                <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2 text-[#111214]">
                    {{ \App\Support\Money::format($hasCash ? $report['totalExpense'] : $totalSplitOwed, $group->currency) }}
                </p>
                <p class="text-xs text-neutral-500 mt-1">
                    @if ($report['pendingExpensesTotal'] > 0)
                        + {{ \App\Support\Money::format($report['pendingExpensesTotal'], $group->currency) }} menunggu persetujuan
                    @else
                        Seluruh nominal terhitung bersih
                    @endif
                </p>
            </div>
            <a href="{{ route('groups.reports.index', $group) }}" class="mt-4 inline-flex items-center text-xs font-bold text-[#111214] underline decoration-[#D4F542] decoration-2 underline-offset-4">
                Buka Laporan & Grafik →
            </a>
        </x-bento-card>
    </div>

    <!-- Clean 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-bento-card class="lg:col-span-7 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-[#111214]">Transaksi Terbaru</h2>
                <a href="{{ route('groups.transactions.index', $group) }}" class="text-xs font-bold text-neutral-600 hover:text-[#111214]">
                    Semua ({{ $report['transactionCount'] }}) →
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="py-8 text-center text-sm text-neutral-500">
                    Belum ada transaksi. Klik <strong>+ Catat Transaksi</strong> untuk memulai.
                </div>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($recentTransactions->take(5) as $txn)
                        <a href="{{ route('groups.transactions.show', [$group, $txn]) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-neutral-50 px-2 -mx-2 rounded-2xl transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-avatar :user="$txn->payer ?? $txn->creator" size="sm" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#111214] truncate">{{ $txn->title }}</p>
                                    <p class="text-[11px] text-neutral-500">
                                        {{ $txn->transaction_date->format('d M Y') }} · {{ $txn->status->label() }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-sm font-extrabold tabular-nums shrink-0 {{ $txn->type->isCashInflow() ? 'text-emerald-600' : 'text-[#111214]' }}">
                                {{ $txn->type->isCashInflow() ? '+' : '-' }}{{ \App\Support\Money::format($txn->amount, $group->currency) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-bento-card>

        <x-bento-card class="lg:col-span-5 space-y-3">
            @if ($hasSplit)
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#111214]">Siapa Berutang ke Siapa</h2>
                    <a href="{{ route('groups.splits.index', $group) }}" class="text-xs font-bold text-neutral-600 hover:text-[#111214]">Kelola →</a>
                </div>

                @if (count($report['splitSummary']['debts']) === 0)
                    <p class="text-sm text-neutral-500 py-6 text-center">Semua tagihan split sudah lunas.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach (array_slice($report['splitSummary']['debts'], 0, 5) as $debt)
                            <div class="flex items-center justify-between gap-2 rounded-2xl bg-neutral-50 border border-neutral-200 px-3.5 py-2.5 text-xs">
                                <span><strong>{{ $debt['from_user']->name }}</strong> → {{ $debt['to_user']->name }}</span>
                                <span class="font-extrabold tabular-nums text-[#111214]">{{ \App\Support\Money::format($debt['amount'], $group->currency) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <h2 class="text-base font-extrabold text-[#111214]">Aktivitas Terbaru</h2>
                @if ($recentLogs->isEmpty())
                    <p class="text-sm text-neutral-500 py-6 text-center">Belum ada catatan aktivitas.</p>
                @else
                    <div class="space-y-3 pt-1">
                        @foreach ($recentLogs->take(5) as $log)
                            <div class="flex items-start gap-2.5 text-xs">
                                <span class="w-2 h-2 rounded-full bg-[#D4F542] border border-[#111214] mt-1.5 shrink-0"></span>
                                <div class="min-w-0">
                                    <p class="text-neutral-800">{{ $log->description }}</p>
                                    <p class="text-[11px] text-neutral-400">{{ $log->created_at?->diffForHumans() }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </x-bento-card>
    </div>
</div>
@endsection
