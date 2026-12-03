@extends('layouts.app')

@section('title', 'Reimbursement — '.$group->name)
@section('page_title', 'Manajemen Reimbursement')

@section('content')
<x-group-header :group="$group" active="reimbursements" :role="$role" />

@php
    $canManage = $role?->canManageFinances() && ! $group->isArchived();
@endphp

<div class="space-y-6">
    <!-- Top Summary Bento Row -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-bento-card>
            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Tahap 1: Verifikasi</span>
            <p class="text-2xl font-extrabold tabular-nums mt-2">{{ $pendingApproval->count() }} Pengajuan</p>
            <p class="text-xs text-neutral-500 mt-0.5">Total: {{ \App\Support\Money::format($pendingApproval->sum('amount'), $group->currency) }}</p>
        </x-bento-card>

        <x-bento-card variant="obsidian">
            <span class="px-2.5 py-0.5 rounded-full bg-[#D4F542] text-[#111214] text-[11px] font-bold">Tahap 2: Kewajiban Ganti Dana</span>
            <p class="text-2xl font-extrabold tabular-nums mt-2">{{ \App\Support\Money::format($awaitingPayout->sum('amount'), $group->currency) }}</p>
            <p class="text-xs text-neutral-400 mt-0.5">{{ $awaitingPayout->count() }} item disetujui, menunggu pencairan kas</p>
        </x-bento-card>

        <x-bento-card variant="lime">
            <span class="px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Sudah Diganti (Reimbursed)</span>
            <p class="text-2xl font-extrabold tabular-nums mt-2">{{ \App\Support\Money::format($paidHistory->sum('amount'), $group->currency) }}</p>
            <p class="text-xs text-[#111214]/75 mt-0.5">{{ $paidHistory->count() }} pencairan selesai</p>
        </x-bento-card>
    </div>

    <!-- Section 1: Pending Approval -->
    <x-bento-card padding="p-0 overflow-hidden">
        <div class="p-5 border-b border-neutral-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-[#111214]">1. Menunggu Persetujuan Pengeluaran</h2>
                <p class="text-xs text-neutral-500">Bendahara memverifikasi bukti belanja sebelum pengeluaran diakui sebagai kewajiban reimbursement.</p>
            </div>
            @can('create', [\App\Models\Transaction::class, $group])
                <a href="{{ route('groups.transactions.create', ['group' => $group, 'intent' => 'reimbursement']) }}" class="rounded-full bg-[#111214] text-white px-4 py-2 text-xs font-bold hover:bg-neutral-800 transition">
                    + Ajukan Reimbursement
                </a>
            @endcan
        </div>

        @if ($pendingApproval->isEmpty())
            <div class="p-6 text-center text-sm text-neutral-500">Tidak ada pengajuan yang menunggu verifikasi.</div>
        @else
            <div class="divide-y divide-neutral-100">
                @foreach ($pendingApproval as $item)
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <x-avatar :user="$item->requester" size="md" />
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('groups.transactions.show', [$group, $item->transaction]) }}" class="text-sm font-extrabold text-[#111214] hover:underline">
                                        {{ $item->transaction->title }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Menunggu Verifikasi</span>
                                </div>
                                <p class="text-xs text-neutral-600 mt-0.5">
                                    Pengaju: <strong>{{ $item->requester->name }}</strong> · Tanggal: {{ $item->transaction->transaction_date->format('d M Y') }} ·
                                    Bukti: {{ $item->transaction->attachments->count() }} file
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="text-base font-extrabold tabular-nums text-[#111214] mr-2">{{ \App\Support\Money::format($item->amount, $group->currency) }}</span>

                            @if ($canManage)
                                <form method="POST" action="{{ route('groups.reimbursements.approve', [$group, $item]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 py-2 text-xs font-extrabold transition">
                                        ✓ Setujui
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('groups.reimbursements.reject', [$group, $item]) }}" data-prompt-reason="Alasan penolakan reimbursement" data-prompt-title="Tolak Reimbursement">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-rose-300 text-rose-600 hover:bg-rose-50 px-4 py-2 text-xs font-bold transition">
                                        ✕ Tolak
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-bento-card>

    <!-- Section 2: Approved & Ready for Payout -->
    <x-bento-card padding="p-0 overflow-hidden">
        <div class="p-5 border-b border-neutral-100">
            <h2 class="text-base font-extrabold text-[#111214]">2. Disetujui — Menunggu Pembayaran Penggantian (Payout)</h2>
            <p class="text-xs text-neutral-500">Saldo kas hanya akan berkurang saat bendahara mencatat pembayaran penggantian di bawah ini.</p>
        </div>

        @if ($awaitingPayout->isEmpty())
            <div class="p-6 text-center text-sm text-neutral-500">Semua reimbursement yang disetujui telah dibayarkan.</div>
        @else
            <div class="divide-y divide-neutral-100">
                @foreach ($awaitingPayout as $item)
                    <div class="p-4 sm:p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$item->requester" size="sm" />
                                <div>
                                    <a href="{{ route('groups.transactions.show', [$group, $item->transaction]) }}" class="text-sm font-extrabold text-[#111214] hover:underline">
                                        {{ $item->transaction->title }}
                                    </a>
                                    <p class="text-xs text-neutral-500">
                                        Penerima: <strong>{{ $item->requester->name }}</strong> · Disetujui oleh {{ $item->approver?->name }} ({{ $item->approved_at?->format('d M Y') }})
                                    </p>
                                </div>
                            </div>
                            <span class="text-lg font-extrabold tabular-nums text-[#111214]">{{ \App\Support\Money::format($item->amount, $group->currency) }}</span>
                        </div>

                        @if ($canManage)
                            <form method="POST" action="{{ route('groups.reimbursements.pay', [$group, $item]) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 bg-neutral-50 rounded-2xl p-3 border border-neutral-200">
                                @csrf
                                <div class="lg:col-span-3">
                                    <select name="cash_account_id" required class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                                        @foreach ($cashAccounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Support\Money::formatCompact($acc->current_balance, $group->currency) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="lg:col-span-2">
                                    <select name="payout_method" required class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                                        <option value="bank_transfer">Transfer Bank</option>
                                        <option value="ewallet">E-Wallet</option>
                                        <option value="cash">Tunai</option>
                                    </select>
                                </div>
                                <div class="lg:col-span-3">
                                    <input type="text" name="payout_notes" placeholder="Catatan transfer..." class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                                </div>
                                <div class="lg:col-span-2">
                                    <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-[11px] text-neutral-600">
                                </div>
                                <div class="lg:col-span-2">
                                    <button type="submit" class="w-full rounded-full bg-[#111214] hover:bg-neutral-800 text-white py-2 px-4 text-xs font-bold transition">
                                        Bayar Sekarang
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-bento-card>

    <!-- Section 3: Paid & Rejected History -->
    @if ($paidHistory->isNotEmpty() || $rejectedList->isNotEmpty())
        <x-bento-card padding="p-0 overflow-hidden">
            <div class="p-5 border-b border-neutral-100">
                <h2 class="text-base font-extrabold text-[#111214]">3. Riwayat Selesai & Ditolak</h2>
            </div>
            <div class="divide-y divide-neutral-100">
                @foreach ($paidHistory->concat($rejectedList) as $item)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs sm:text-sm">
                        <div>
                            <a href="{{ route('groups.transactions.show', [$group, $item->transaction]) }}" class="font-bold text-[#111214] hover:underline">
                                {{ $item->transaction->title }}
                            </a>
                            <p class="text-xs text-neutral-500">
                                {{ $item->requester->name }} ·
                                @if ($item->payout_status === \App\Enums\ReimbursementPayoutStatus::Paid)
                                    Dibayar {{ $item->paid_at?->format('d M Y') }} via {{ $item->payoutCashAccount?->name }} ({{ strtoupper((string) $item->payout_method) }})
                                @else
                                    Ditolak: {{ $item->rejection_reason }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $item->payout_status === \App\Enums\ReimbursementPayoutStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $item->payout_status === \App\Enums\ReimbursementPayoutStatus::Paid ? 'Sudah Diganti' : 'Ditolak' }}
                            </span>
                            <span class="font-extrabold tabular-nums">{{ \App\Support\Money::format($item->amount, $group->currency) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-bento-card>
    @endif
</div>
@endsection
