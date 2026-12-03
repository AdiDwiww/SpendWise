@extends('layouts.app')

@section('title', 'Laporan Keuangan — '.$group->name)
@section('page_title', 'Laporan & Analitik Keuangan')

@section('content')
<x-group-header :group="$group" active="reports" :role="$role" />

<div class="space-y-6">
    <!-- Filter & Export Toolbar -->
    <x-bento-card padding="p-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('groups.reports.index', $group) }}" class="flex flex-wrap items-center gap-2.5">
                <label class="text-xs font-bold text-neutral-500">Periode:</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-full border border-neutral-300 px-3.5 py-1.5 text-xs">
                <span class="text-xs text-neutral-400">s/d</span>
                <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-full border border-neutral-300 px-3.5 py-1.5 text-xs">
                <button type="submit" class="rounded-full bg-[#111214] text-white px-4 py-1.5 text-xs font-bold">Terapkan</button>
                @if ($fromDate || $toDate)
                    <a href="{{ route('groups.reports.index', $group) }}" class="text-xs font-semibold text-neutral-500 hover:text-[#111214]">Reset</a>
                @endif
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('groups.reports.csv', ['group' => $group, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="rounded-full border border-neutral-300 bg-white hover:border-[#111214] px-4 py-2 text-xs font-bold text-[#111214] transition">
                    ↓ Export CSV
                </a>
                <a href="{{ route('groups.reports.pdf', ['group' => $group, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 py-2 text-xs font-extrabold transition">
                    ↓ Export PDF
                </a>
            </div>
        </div>
    </x-bento-card>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-bento-card>
            <p class="text-xs font-semibold text-neutral-500">Total Pemasukan</p>
            <p class="text-2xl font-extrabold tabular-nums text-emerald-600 mt-1">{{ \App\Support\Money::format($report['totalIncome'], $group->currency) }}</p>
            <p class="text-[11px] text-neutral-400 mt-1">Dana masuk & kontribusi sah</p>
        </x-bento-card>
        <x-bento-card>
            <p class="text-xs font-semibold text-neutral-500">Total Pengeluaran</p>
            <p class="text-2xl font-extrabold tabular-nums text-[#111214] mt-1">{{ \App\Support\Money::format($report['totalExpense'], $group->currency) }}</p>
            <p class="text-[11px] text-neutral-400 mt-1">Tidak termasuk pending/batal</p>
        </x-bento-card>
        <x-bento-card variant="lime">
            <p class="text-xs font-bold text-[#111214]/75">Saldo Kas Akhir</p>
            <p class="text-2xl font-extrabold tabular-nums text-[#111214] mt-1">{{ \App\Support\Money::format($report['cashBalance'], $group->currency) }}</p>
            <p class="text-[11px] text-[#111214]/70 mt-1">Saldo aktual seluruh akun kas</p>
        </x-bento-card>
        <x-bento-card variant="obsidian">
            <p class="text-xs font-semibold text-neutral-400">Reimbursement Belum Cair</p>
            <p class="text-2xl font-extrabold tabular-nums text-[#D4F542] mt-1">{{ \App\Support\Money::format($report['unpaidReimbursementTotal'], $group->currency) }}</p>
            <p class="text-[11px] text-neutral-400 mt-1">Kewajiban penggantian ke anggota</p>
        </x-bento-card>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-bento-card class="lg:col-span-7 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-[#111214]">Grafik Pengeluaran per Bulan</h2>
                <p class="text-xs text-neutral-500">Pengeluaran sah yang telah disetujui/dibayar</p>
            </div>
            <div class="h-64">
                <canvas
                    data-sw-bar-chart
                    data-labels='@json($report["monthlyChart"]["labels"])'
                    data-values='@json($report["monthlyChart"]["totals"])'
                ></canvas>
            </div>
        </x-bento-card>

        <x-bento-card class="lg:col-span-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-[#111214]">Pengeluaran per Kategori</h2>
                <p class="text-xs text-neutral-500">Proporsi alokasi dana grup</p>
            </div>
            @if (count($report['categoryBreakdown']) === 0)
                <p class="text-sm text-neutral-500 py-10 text-center">Belum ada data kategori pada periode ini.</p>
            @else
                <div class="h-64">
                    <canvas
                        data-sw-doughnut-chart
                        data-labels='@json(array_column($report["categoryBreakdown"], "name"))'
                        data-values='@json(array_column($report["categoryBreakdown"], "total"))'
                        data-colors='@json(array_column($report["categoryBreakdown"], "color"))'
                    ></canvas>
                </div>
            @endif
        </x-bento-card>
    </div>

    <!-- Member Breakdown & Largest Transactions -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-bento-card class="lg:col-span-6 space-y-3">
            <h2 class="text-base font-extrabold text-[#111214]">Pengeluaran Berdasarkan Anggota / Pembayar</h2>
            @if (count($report['memberExpenses']) === 0)
                <p class="text-xs text-neutral-500">Belum ada pengeluaran tercatat.</p>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($report['memberExpenses'] as $me)
                        <div class="py-3 flex items-center justify-between gap-2 text-sm">
                            <div>
                                <p class="font-bold text-[#111214]">{{ $me['user_name'] }}</p>
                                <p class="text-xs text-neutral-500">{{ $me['count'] }} transaksi</p>
                            </div>
                            <span class="font-extrabold tabular-nums">{{ \App\Support\Money::format($me['total'], $group->currency) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-bento-card>

        <x-bento-card class="lg:col-span-6 space-y-3">
            <h2 class="text-base font-extrabold text-[#111214]">Transaksi Pengeluaran Terbesar</h2>
            @if ($report['largestTransactions']->isEmpty())
                <p class="text-xs text-neutral-500">Belum ada pengeluaran tercatat.</p>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($report['largestTransactions'] as $lt)
                        <a href="{{ route('groups.transactions.show', [$group, $lt]) }}" class="py-3 flex items-center justify-between gap-2 text-sm hover:bg-neutral-50 px-2 -mx-2 rounded-xl">
                            <div class="min-w-0">
                                <p class="font-bold text-[#111214] truncate">{{ $lt->title }}</p>
                                <p class="text-xs text-neutral-500">{{ $lt->transaction_date->format('d M Y') }} · {{ $lt->category?->name ?? 'Umum' }}</p>
                            </div>
                            <span class="font-extrabold tabular-nums shrink-0">{{ \App\Support\Money::format($lt->amount, $group->currency) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-bento-card>
    </div>

    <!-- Pending Reimbursement Liability Detail -->
    @if ($report['unpaidReimbursements']->isNotEmpty())
        <x-bento-card class="space-y-3">
            <h2 class="text-base font-extrabold text-[#111214]">Daftar Reimbursement yang Belum Selesai</h2>
            <div class="divide-y divide-neutral-100">
                @foreach ($report['unpaidReimbursements'] as $ur)
                    <div class="py-3 flex items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-bold text-[#111214]">{{ $ur->transaction->title }}</p>
                            <p class="text-xs text-neutral-500">Pengaju: {{ $ur->requester->name }} · Disetujui {{ $ur->approved_at?->format('d M Y') }}</p>
                        </div>
                        <span class="font-extrabold tabular-nums text-amber-700">{{ \App\Support\Money::format($ur->amount, $group->currency) }}</span>
                    </div>
                @endforeach
            </div>
        </x-bento-card>
    @endif
</div>
@endsection
