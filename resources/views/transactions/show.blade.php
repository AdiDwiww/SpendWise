@extends('layouts.app')

@section('title', $transaction->title.' — '.$group->name)
@section('page_title', 'Detail Transaksi')

@section('content')
<x-group-header :group="$group" active="transactions" :role="$role" />

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Main Transaction Summary & Splits -->
    <div class="lg:col-span-8 space-y-6">
        <x-bento-card>
            <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-neutral-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-full bg-neutral-100 text-[#111214]">{{ $transaction->reference_code }}</span>
                        <span class="text-xs font-semibold text-neutral-500">{{ $transaction->type->label() }}</span>
                        <x-status-pill :status="$transaction->status" />
                    </div>
                    <h1 class="text-2xl font-extrabold text-[#111214] mt-2">{{ $transaction->title }}</h1>
                    @if ($transaction->description)
                        <p class="text-sm text-neutral-600 mt-1">{{ $transaction->description }}</p>
                    @endif
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs text-neutral-500">Nominal Transaksi</p>
                    <p class="text-3xl font-extrabold tabular-nums text-[#111214]">
                        {{ \App\Support\Money::format($transaction->amount, $group->currency) }}
                    </p>
                    <p class="text-xs text-neutral-500 mt-1">{{ $transaction->transaction_date->format('d F Y') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 text-xs">
                <div>
                    <p class="text-neutral-400">Kategori</p>
                    <p class="font-bold text-[#111214] mt-0.5">{{ $transaction->category?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-neutral-400">Sumber Dana</p>
                    <p class="font-bold text-[#111214] mt-0.5">{{ $transaction->funding_source->label() }}</p>
                </div>
                <div>
                    <p class="text-neutral-400">Dicatat Oleh</p>
                    <p class="font-bold text-[#111214] mt-0.5">{{ $transaction->creator->name }}</p>
                </div>
                <div>
                    <p class="text-neutral-400">Pembayar</p>
                    <p class="font-bold text-[#111214] mt-0.5">{{ $transaction->payer?->name ?? ($transaction->cashAccount?->name ?? 'Kas Grup') }}</p>
                </div>
            </div>

            @if ($transaction->rejected_reason)
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 mt-2">
                    <strong>Alasan Penolakan:</strong> {{ $transaction->rejected_reason }}
                </div>
            @endif

            @if ($transaction->reversal_reason)
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 mt-2">
                    <strong>Dibatalkan (Reversal) oleh {{ $transaction->reverser?->name }}:</strong> {{ $transaction->reversal_reason }}
                </div>
            @endif

            <!-- Action Buttons for Financial Managers -->
            <div class="flex flex-wrap items-center gap-2.5 pt-4 mt-2 border-t border-neutral-100">
                @can('approveOrReject', $transaction)
                    <form method="POST" action="{{ route('groups.transactions.approve', [$group, $transaction]) }}" data-confirm="Setujui transaksi ini?" data-confirm-title="Persetujuan Transaksi">
                        @csrf
                        <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-5 py-2 text-xs font-extrabold transition">
                            ✓ Setujui Pengeluaran
                        </button>
                    </form>

                    <form method="POST" action="{{ route('groups.transactions.reject', [$group, $transaction]) }}" data-prompt-reason="Alasan penolakan pengeluaran" data-prompt-title="Tolak Pengeluaran">
                        @csrf
                        <button type="submit" class="rounded-full border border-rose-300 text-rose-600 hover:bg-rose-50 px-5 py-2 text-xs font-bold transition">
                            ✕ Tolak Pengajuan
                        </button>
                    </form>
                @endcan

                @can('reverse', $transaction)
                    <form method="POST" action="{{ route('groups.transactions.reverse', [$group, $transaction]) }}" data-prompt-reason="Alasan pembatalan (reversal) transaksi untuk audit" data-prompt-title="Batalkan Transaksi (Reversal)">
                        @csrf
                        <button type="submit" class="rounded-full border border-neutral-300 text-neutral-700 hover:border-rose-400 hover:text-rose-600 px-5 py-2 text-xs font-bold transition">
                            ↺ Batalkan / Reversal
                        </button>
                    </form>
                @endcan
            </div>
        </x-bento-card>

        <!-- Split Bill Breakdown on this Transaction -->
        @if ($transaction->splits->isNotEmpty())
            <x-bento-card class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-[#111214]">Rincian Split Bill ({{ $transaction->split_method->label() }})</h2>
                        <p class="text-xs text-neutral-500">Status pelunasan tiap peserta.</p>
                    </div>
                    <a href="{{ route('groups.splits.index', $group) }}" class="text-xs font-bold underline decoration-[#D4F542] decoration-2">Lihat Ringkasan Split</a>
                </div>

                <div class="divide-y divide-neutral-100">
                    @foreach ($transaction->splits as $split)
                        @php $rem = $split->remainingAmount(); @endphp
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$split->user" size="sm" />
                                <div>
                                    <p class="text-sm font-bold text-[#111214]">{{ $split->user->name }}</p>
                                    <p class="text-xs text-neutral-500">
                                        Bagian: <strong class="tabular-nums">{{ \App\Support\Money::format($split->amount, $group->currency) }}</strong>
                                        @if ($split->owedToUser && (int) $split->owed_to_user_id !== (int) $split->user_id)
                                            · Bayar ke {{ $split->owedToUser->name }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $rem <= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $split->status->label() }}
                                    @if ($rem > 0)
                                        (Sisa {{ \App\Support\Money::format($rem, $group->currency) }})
                                    @endif
                                </span>

                                @if ($rem > 0 && $transaction->status->countsTowardExpense() && ! $group->isArchived()
                                    && ($role?->canManageFinances() || (int) $split->user_id === (int) auth()->id() || (int) $split->owed_to_user_id === (int) auth()->id()))
                                    <form method="POST" action="{{ route('groups.splits.settle', [$group, $split]) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="payment_method" value="bank_transfer">
                                        <input type="hidden" name="payment_date" value="{{ now()->toDateString() }}">
                                        <input type="number" step="1" min="1" max="{{ $rem }}" name="amount" value="{{ (int) round($rem) }}" class="w-24 rounded-full border border-neutral-300 px-2.5 py-1 text-xs font-bold tabular-nums">
                                        <button type="submit" class="rounded-full bg-[#111214] text-white px-3 py-1 text-xs font-bold hover:bg-neutral-800">
                                            Lunasi
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-bento-card>
        @endif
    </div>

    <!-- Right Sidebar: Reimbursement Status + Attachments + Cash Movements -->
    <div class="lg:col-span-4 space-y-4">
        @if ($transaction->reimbursement)
            <x-bento-card variant="obsidian" class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-neutral-400 font-semibold">Status Reimbursement</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#D4F542] text-[#111214] text-[11px] font-bold">
                        {{ $transaction->reimbursement->payout_status->label() }}
                    </span>
                </div>
                <p class="text-sm text-neutral-300">
                    Pengaju: <strong>{{ $transaction->reimbursement->requester->name }}</strong>
                </p>
                <p class="text-xs text-neutral-400">
                    Persetujuan: <strong class="text-white">{{ $transaction->reimbursement->approval_status->label() }}</strong>
                </p>
                @if ($transaction->reimbursement->paid_at)
                    <p class="text-xs text-neutral-400">
                        Dibayarkan pada {{ $transaction->reimbursement->paid_at->format('d M Y H:i') }}
                        dari {{ $transaction->reimbursement->payoutCashAccount?->name }}
                    </p>
                @endif
                <a href="{{ route('groups.reimbursements.index', $group) }}" class="inline-block rounded-full bg-white text-[#111214] px-4 py-2 text-xs font-bold mt-2">
                    Kelola di Modul Reimbursement →
                </a>
            </x-bento-card>
        @endif

        <x-bento-card class="space-y-3">
            <h3 class="text-base font-extrabold text-[#111214]">Bukti Transaksi ({{ $transaction->attachments->count() }})</h3>
            @if ($transaction->attachments->isEmpty())
                <p class="text-xs text-neutral-500">Tidak ada lampiran bukti.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($transaction->attachments as $att)
                        <div class="rounded-2xl border border-neutral-200 p-3 space-y-2">
                            @if ($att->isImage())
                                <a href="{{ route('groups.attachments.show', [$group, $att]) }}" target="_blank" class="block overflow-hidden rounded-xl border border-neutral-100">
                                    <img src="{{ route('groups.attachments.show', [$group, $att]) }}" alt="{{ $att->original_name }}" class="w-full max-h-44 object-cover">
                                </a>
                            @endif
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold truncate">{{ $att->original_name }}</span>
                                <a href="{{ route('groups.attachments.show', [$group, $att]) }}" target="_blank" class="shrink-0 font-bold underline">Buka</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-bento-card>

        @if ($transaction->cashMovements->isNotEmpty())
            <x-bento-card class="space-y-3">
                <h3 class="text-base font-extrabold text-[#111214]">Dampak Kas Grup</h3>
                <div class="space-y-2">
                    @foreach ($transaction->cashMovements as $mv)
                        <div class="rounded-2xl bg-neutral-50 border border-neutral-200 p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between font-bold">
                                <span>{{ $mv->cashAccount->name }}</span>
                                <span class="{{ $mv->direction === \App\Enums\CashMovementDirection::In ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $mv->direction === \App\Enums\CashMovementDirection::In ? '+' : '-' }}{{ \App\Support\Money::format($mv->amount, $group->currency) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-neutral-500">
                                {{ $mv->movement_type->label() }} · Saldo: {{ \App\Support\Money::format($mv->balance_before, $group->currency) }} → {{ \App\Support\Money::format($mv->balance_after, $group->currency) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </x-bento-card>
        @endif
    </div>
</div>
@endsection
