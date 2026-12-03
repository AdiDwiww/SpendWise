@extends('layouts.app')

@section('title', 'Split Bill — '.$group->name)
@section('page_title', 'Split Bill & Penyelesaian')

@section('content')
<x-group-header :group="$group" active="splits" :role="$role" />

<div class="space-y-6">
    <!-- Top Split Summary Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <!-- Net Debts ("Siapa Harus Bayar Siapa") -->
        <x-bento-card variant="lime" class="lg:col-span-5 space-y-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Ringkasan Utang-Piutang Bersih</span>
                <h2 class="text-xl font-extrabold text-[#111214] mt-2">Siapa Berutang ke Siapa</h2>
            </div>

            @if (count($summary['debts']) === 0)
                <div class="rounded-2xl bg-white/75 border border-[#111214]/15 p-4 text-sm font-semibold text-[#111214]">
                    Semua tagihan split bill antaranggota sudah lunas!
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($summary['debts'] as $debt)
                        <div class="rounded-2xl bg-white border border-[#111214]/15 p-3.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0 text-xs sm:text-sm">
                                <x-avatar :user="$debt['from_user']" size="xs" />
                                <span class="truncate"><strong>{{ $debt['from_user']->name }}</strong> → <strong>{{ $debt['to_user']->name }}</strong></span>
                            </div>
                            <span class="font-extrabold tabular-nums text-sm shrink-0 text-[#111214]">
                                {{ \App\Support\Money::format($debt['amount'], $group->currency) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-bento-card>

        <!-- Member Contribution & Net Balance -->
        <x-bento-card class="lg:col-span-7 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-[#111214]">Kontribusi & Posisi Bersih Anggota</h2>
                <p class="text-xs text-neutral-500">Perbandingan total talangan yang dibayar di muka vs total bagian beban masing-masing.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-neutral-100 text-[11px] uppercase text-neutral-400">
                            <th class="py-2.5 pr-3">Anggota</th>
                            <th class="py-2.5 px-3 text-right">Dibayar di Muka</th>
                            <th class="py-2.5 px-3 text-right">Total Bagian</th>
                            <th class="py-2.5 pl-3 text-right">Posisi Bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($summary['members'] as $row)
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :user="$row['user']" size="xs" />
                                        <span class="font-bold text-[#111214]">{{ $row['user']->name }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right tabular-nums">{{ \App\Support\Money::format($row['paid_upfront'], $group->currency) }}</td>
                                <td class="py-3 px-3 text-right tabular-nums">{{ \App\Support\Money::format($row['share_total'], $group->currency) }}</td>
                                <td class="py-3 pl-3 text-right font-extrabold tabular-nums {{ $row['net_balance'] > 0 ? 'text-emerald-600' : ($row['net_balance'] < 0 ? 'text-rose-600' : 'text-neutral-500') }}">
                                    {{ $row['net_balance'] > 0 ? '+' : '' }}{{ \App\Support\Money::format($row['net_balance'], $group->currency) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-bento-card>
    </div>

    <!-- Unpaid / Partial Splits Action List -->
    <x-bento-card padding="p-0 overflow-hidden">
        <div class="p-5 border-b border-neutral-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-[#111214]">Tagihan Belum Lunas ({{ $openSplits->count() }})</h2>
                <p class="text-xs text-neutral-500">Catat pelunasan penuh atau cicilan parsial untuk setiap bagian tagihan.</p>
            </div>
            @can('create', [\App\Models\Transaction::class, $group])
                <a href="{{ route('groups.transactions.create', ['group' => $group, 'intent' => 'split']) }}" class="rounded-full bg-[#111214] text-white px-4 py-2 text-xs font-bold hover:bg-neutral-800 transition">
                    + Tambah Split Bill
                </a>
            @endcan
        </div>

        @if ($openSplits->isEmpty())
            <div class="p-8 text-center text-sm text-neutral-500">Tidak ada tagihan split bill yang belum lunas.</div>
        @else
            <div class="divide-y divide-neutral-100">
                @foreach ($openSplits as $split)
                    @php $rem = $split->remainingAmount(); @endphp
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('groups.transactions.show', [$group, $split->transaction]) }}" class="text-sm font-extrabold text-[#111214] hover:underline">
                                    {{ $split->transaction->title }}
                                </a>
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                                    {{ $split->status->label() }}
                                </span>
                            </div>
                            <p class="text-xs text-neutral-600">
                                <strong>{{ $split->user->name }}</strong> berutang kepada <strong>{{ $split->owedToUser?->name ?? 'Kas Grup' }}</strong> ·
                                Sisa: <strong class="tabular-nums text-[#111214]">{{ \App\Support\Money::format($rem, $group->currency) }}</strong>
                                (dari {{ \App\Support\Money::format($split->amount, $group->currency) }})
                            </p>
                        </div>

                        @if (! $group->isArchived() && ($role?->canManageFinances() || (int) $split->user_id === (int) auth()->id() || (int) $split->owed_to_user_id === (int) auth()->id()))
                            <form method="POST" action="{{ route('groups.splits.settle', [$group, $split]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="payment_method" class="rounded-full border border-neutral-300 px-3 py-1.5 text-xs bg-white">
                                    <option value="bank_transfer">Transfer Bank</option>
                                    <option value="ewallet">E-Wallet</option>
                                    <option value="cash">Tunai</option>
                                </select>
                                <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="rounded-full border border-neutral-300 px-3 py-1.5 text-xs">
                                <input type="number" step="1" min="1" max="{{ $rem }}" name="amount" value="{{ (int) round($rem) }}" class="w-28 rounded-full border border-neutral-300 px-3 py-1.5 text-xs font-bold tabular-nums">
                                <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 py-1.5 text-xs font-extrabold transition">
                                    Catat Bayar
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-bento-card>

    <!-- Settlement History -->
    @if ($settlementHistory->isNotEmpty())
        <x-bento-card padding="p-0 overflow-hidden">
            <div class="p-5 border-b border-neutral-100">
                <h2 class="text-base font-extrabold text-[#111214]">Riwayat Penyelesaian Pembayaran</h2>
            </div>
            <div class="divide-y divide-neutral-100">
                @foreach ($settlementHistory as $pay)
                    <div class="p-4 flex items-center justify-between gap-3 text-xs sm:text-sm">
                        <div>
                            <p class="font-bold text-[#111214]">
                                {{ $pay->payer->name }} membayar {{ $pay->payee?->name ?? 'Kas Grup' }}
                            </p>
                            <p class="text-xs text-neutral-500">
                                {{ $pay->split?->transaction?->title }} · {{ $pay->payment_date->format('d M Y') }} · {{ strtoupper($pay->payment_method) }}
                            </p>
                        </div>
                        <span class="font-extrabold tabular-nums text-emerald-600">
                            {{ \App\Support\Money::format($pay->amount, $group->currency) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </x-bento-card>
    @endif
</div>
@endsection
