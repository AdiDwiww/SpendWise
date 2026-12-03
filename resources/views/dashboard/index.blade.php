@extends('layouts.app')

@section('title', 'Dashboard — SpendWise')
@section('page_title', 'Beranda')

@section('content')
@php
    $user = auth()->user();
    $utilizationPercent = $totalIncomes > 0 ? min(100, round(($totalExpenses / $totalIncomes) * 100, 1)) : ($totalExpenses > 0 ? 100 : 0);
@endphp

<div class="space-y-6">
    <!-- Calm Greeting Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111214]">Halo, {{ $user->name }}</h1>
            <p class="text-sm text-neutral-500 mt-0.5">Ringkasan cepat grup dan posisi keuangan Anda hari ini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('groups.join.create') }}" class="rounded-full bg-white border border-neutral-300 hover:border-[#111214] px-4 py-2 text-xs sm:text-sm font-semibold text-[#111214] transition">
                Gabung Kode
            </a>
            <a href="{{ route('groups.create') }}" class="rounded-full bg-[#111214] hover:bg-neutral-800 text-white px-5 py-2 text-xs sm:text-sm font-bold transition">
                + Buat Grup
            </a>
        </div>
    </div>

    @if ($groups->isEmpty())
        <!-- Guided First-Time Onboarding Card -->
        <x-bento-card variant="lime" class="p-6 sm:p-8">
            <div class="max-w-2xl space-y-4">
                <span class="inline-block px-3 py-1 rounded-full bg-[#111214] text-[#D4F542] text-xs font-bold">Mulai dalam 1 menit</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#111214]">Buat ruang keuangan bersama pertama Anda</h2>
                <p class="text-sm text-[#111214]/80 leading-relaxed">
                    Anda belum tergabung di grup mana pun. Buat grup untuk split bill nongkrong, kas teman kos, liburan, atau kepanitiaan—atau masukkan kode undangan dari teman Anda.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('groups.create') }}" class="rounded-full bg-[#111214] text-white px-6 py-3 text-sm font-bold hover:bg-neutral-800 transition">
                        + Buat Grup Pertama
                    </a>
                    <a href="{{ route('groups.join.create') }}" class="rounded-full bg-white border border-[#111214]/25 text-[#111214] px-5 py-3 text-sm font-bold hover:bg-neutral-50 transition">
                        Masukkan Kode Undangan
                    </a>
                </div>
            </div>
        </x-bento-card>
    @else
        <!-- Row 1: 3 Calm Core KPI Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-bento-card variant="lime" class="lg:col-span-5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">
                            Total Saldo Kas Grup
                        </span>
                        <p class="text-3xl sm:text-4xl font-extrabold tabular-nums mt-3">
                            {{ \App\Support\Money::format($totalCashBalance) }}
                        </p>
                        <p class="text-xs font-medium text-[#111214]/75 mt-1">
                            Di {{ $totalGroups }} grup · {{ $totalTransactions }} total transaksi
                        </p>
                    </div>
                    <div class="hidden sm:block shrink-0">
                        <x-radial-gauge :percent="$utilizationPercent" title="Belanja / Masuk" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-4 mt-4 border-t border-[#111214]/15">
                    <div>
                        <p class="text-[11px] font-semibold text-[#111214]/70">Total Pemasukan</p>
                        <p class="text-sm font-extrabold tabular-nums">{{ \App\Support\Money::format($totalIncomes) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-[#111214]/70">Total Pengeluaran</p>
                        <p class="text-sm font-extrabold tabular-nums">{{ \App\Support\Money::format($totalExpenses) }}</p>
                    </div>
                </div>
            </x-bento-card>

            <x-bento-card variant="obsidian" class="lg:col-span-4 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-neutral-400">Kewajiban Split Anda</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#D4F542] text-[#111214] text-[11px] font-bold">
                            {{ $userPayable > 0 ? 'Belum Lunas' : 'Selesai' }}
                        </span>
                    </div>
                    <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-3">
                        {{ \App\Support\Money::format($userPayable) }}
                    </p>
                    <p class="text-xs text-neutral-400 mt-1">Tagihan patungan yang masih perlu Anda bayar</p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-4 mt-4 border-t border-neutral-800">
                    <div>
                        <p class="text-[11px] text-neutral-400">Piutang ke Anda</p>
                        <p class="text-sm font-bold text-[#D4F542] tabular-nums">{{ \App\Support\Money::format($userReceivable) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-neutral-400">Reimburse Belum Cair</p>
                        <p class="text-sm font-bold text-white tabular-nums">{{ \App\Support\Money::format($pendingReimbursementLiability) }}</p>
                    </div>
                </div>
            </x-bento-card>

            <x-bento-card class="lg:col-span-3 flex flex-col justify-between">
                <div>
                    <p class="text-xs font-semibold text-neutral-500">Pengeluaran Terbesar</p>
                    @if ($largestExpense)
                        <p class="text-xl sm:text-2xl font-extrabold tabular-nums text-[#111214] mt-2">
                            {{ \App\Support\Money::format($largestExpense->amount, $largestExpense->group->currency) }}
                        </p>
                        <p class="text-xs font-semibold text-[#111214] mt-1 truncate">{{ $largestExpense->title }}</p>
                        <p class="text-[11px] text-neutral-500 truncate">{{ $largestExpense->group->name }}</p>
                    @else
                        <p class="text-xl font-extrabold text-neutral-400 mt-2">Rp 0</p>
                        <p class="text-xs text-neutral-500 mt-1">Belum ada pengeluaran tercatat.</p>
                    @endif
                </div>
                <a href="{{ route('groups.index') }}" class="inline-flex items-center justify-between rounded-2xl bg-neutral-100 hover:bg-neutral-200 px-3.5 py-2.5 text-xs font-bold text-[#111214] mt-4 transition">
                    <span>Kelola {{ $totalGroups }} Grup</span>
                    <span>→</span>
                </a>
            </x-bento-card>
        </div>

        <!-- Row 2: Active Groups (Primary Action Area) -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base sm:text-lg font-extrabold text-[#111214]">Grup Anda</h2>
                <a href="{{ route('groups.index') }}" class="px-3.5 py-1 rounded-full bg-neutral-200/70 hover:bg-neutral-300 text-xs font-bold text-[#111214] transition">
                    Lihat Semua
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                @foreach ($recentGroups as $g)
                    @php
                        $gExpense = (float) $g->transactions()->countableExpenses()->sum('amount');
                        $gBudget = $g->budget_amount !== null ? (float) $g->budget_amount : null;
                        $gPercent = ($gBudget !== null && $gBudget > 0) ? min(100, round(($gExpense / $gBudget) * 100, 1)) : 0;
                    @endphp
                    <x-bento-card padding="p-4 sm:p-5" class="flex flex-col justify-between hover:border-[#111214]/40 transition">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#D4F542] text-[#111214]">
                                    {{ $g->type->label() }}
                                </span>
                                <x-avatar-stack :users="$g->users" :limit="3" size="xs" />
                            </div>
                            <a href="{{ route('groups.show', $g) }}" class="block text-base font-extrabold text-[#111214] hover:underline truncate mt-3">
                                {{ $g->name }}
                            </a>
                            <p class="text-xs text-neutral-500 mt-0.5">{{ $g->active_members_count }} Anggota · {{ $g->transactions_count }} Transaksi</p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                @if ($gBudget !== null && $gBudget > 0)
                                    <p class="text-[11px] text-neutral-500">Terpakai {{ number_format($gPercent, 0) }}%</p>
                                    <p class="text-sm font-extrabold tabular-nums truncate">{{ \App\Support\Money::formatCompact($gExpense, $g->currency) }}</p>
                                @else
                                    <p class="text-[11px] text-neutral-500">Saldo Kas</p>
                                    <p class="text-sm font-extrabold tabular-nums truncate">{{ \App\Support\Money::formatCompact($g->totalCashBalance(), $g->currency) }}</p>
                                @endif
                            </div>

                            <a href="{{ route('groups.show', $g) }}" class="w-9 h-9 rounded-full bg-[#111214] text-white hover:bg-[#D4F542] hover:text-[#111214] flex items-center justify-center font-bold text-sm transition shrink-0" aria-label="Buka {{ $g->name }}">
                                →
                            </a>
                        </div>
                    </x-bento-card>
                @endforeach
            </div>
        </div>

        <!-- Row 3: 1 Clean Chart + 5 Latest Transactions -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-bento-card class="lg:col-span-7 flex flex-col justify-between space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#111214]">Tren Pengeluaran 6 Bulan</h2>
                        <p class="text-xs text-neutral-500">Ringkasan pengeluaran sah seluruh grup Anda</p>
                    </div>
                    @if (count($categoryChart) > 0)
                        <span class="px-3 py-1 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">
                            Terbanyak: {{ $categoryChart[0]['name'] }}
                        </span>
                    @endif
                </div>

                <div class="h-52 sm:h-56 w-full">
                    <canvas
                        data-sw-bar-chart
                        data-labels='@json($monthlyChart["labels"])'
                        data-values='@json($monthlyChart["totals"])'
                    ></canvas>
                </div>

                @if (count($categoryChart) > 0)
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1">
                        @foreach (array_slice($categoryChart, 0, 4) as $idx => $cat)
                            <div class="shrink-0 rounded-2xl px-3.5 py-2 border text-xs {{ $idx === 0 ? 'bg-[#111214] text-white border-[#111214]' : 'bg-neutral-50 text-[#111214] border-neutral-200' }}">
                                <span class="font-semibold">{{ $cat['name'] }}</span> ·
                                <strong class="tabular-nums">{{ \App\Support\Money::formatCompact($cat['total']) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-bento-card>

            <x-bento-card class="lg:col-span-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#111214]">Aktivitas Terbaru</h2>
                </div>

                @if ($recentTransactions->isEmpty())
                    <p class="text-sm text-neutral-500 py-8 text-center">Belum ada transaksi tercatat.</p>
                @else
                    <div class="divide-y divide-neutral-100">
                        @foreach ($recentTransactions->take(5) as $txn)
                            <a href="{{ route('groups.transactions.show', [$txn->group, $txn]) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-neutral-50 px-2 -mx-2 rounded-2xl transition">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-avatar :user="$txn->payer ?? $txn->creator" size="sm" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#111214] truncate">{{ $txn->title }}</p>
                                        <p class="text-[11px] text-neutral-500 truncate">
                                            {{ $txn->group->name }} · {{ $txn->transaction_date->format('d M') }}
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-extrabold tabular-nums {{ $txn->type->isCashInflow() ? 'text-emerald-600' : 'text-[#111214]' }}">
                                        {{ $txn->type->isCashInflow() ? '+' : '-' }}{{ \App\Support\Money::formatCompact($txn->amount, $txn->group->currency) }}
                                    </p>
                                    <p class="text-[10px] font-semibold text-neutral-400">{{ $txn->status->label() }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-bento-card>
        </div>
    @endif
</div>
@endsection
