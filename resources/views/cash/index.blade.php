@extends('layouts.app')

@section('title', 'Kas & Buku Besar — '.$group->name)
@section('page_title', 'Manajemen Kas Grup')

@section('content')
<x-group-header :group="$group" active="cash" :role="$role" />

@php
    $canManage = $role?->canManageFinances() && ! $group->isArchived();
@endphp

<div class="space-y-6">
    <!-- Cash Summary + Accounts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-bento-card variant="lime" class="lg:col-span-4 flex flex-col justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Total Saldo Kas Aktual</span>
                <p class="text-3xl font-extrabold tabular-nums mt-3">{{ \App\Support\Money::format($totalBalance, $group->currency) }}</p>
                <p class="text-xs text-[#111214]/75 mt-1">Akumulasi seluruh akun kas aktif grup ini</p>
            </div>

            @if ($canManage)
                <div class="flex flex-wrap gap-2 mt-5">
                    <a href="{{ route('groups.transactions.create', ['group' => $group, 'type' => 'income']) }}" class="rounded-full bg-[#111214] text-white px-4 py-2 text-xs font-bold">
                        + Catat Pemasukan
                    </a>
                    <a href="{{ route('groups.transactions.create', ['group' => $group, 'type' => 'adjustment']) }}" class="rounded-full bg-white text-[#111214] border border-[#111214]/25 px-4 py-2 text-xs font-bold">
                        Penyesuaian Saldo
                    </a>
                </div>
            @endif
        </x-bento-card>

        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($accounts as $account)
                <x-bento-card class="flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-[#111214]">{{ $account->name }}</span>
                            @if ($account->is_default)
                                <span class="px-2 py-0.5 rounded-full bg-[#D4F542] text-[#111214] text-[10px] font-bold">Utama</span>
                            @endif
                        </div>
                        <p class="text-[11px] uppercase tracking-wider text-neutral-400 mt-0.5">{{ $account->account_type }}</p>
                        <p class="text-2xl font-extrabold tabular-nums mt-3">{{ \App\Support\Money::format($account->current_balance, $group->currency) }}</p>
                    </div>
                    <p class="text-xs text-neutral-500 mt-3">Saldo Awal: {{ \App\Support\Money::format($account->opening_balance, $group->currency) }}</p>
                </x-bento-card>
            @endforeach

            @if ($canManage)
                <x-bento-card class="border-dashed border-neutral-300">
                    <h3 class="text-sm font-extrabold text-[#111214]">+ Tambah Akun Kas</h3>
                    <form method="POST" action="{{ route('groups.cash.accounts.store', $group) }}" class="mt-3 space-y-2.5">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama akun (mis: Rekening BCA Panitia)" class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="account_type" class="rounded-xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                                <option value="cash">Tunai</option>
                                <option value="bank">Bank</option>
                                <option value="ewallet">E-Wallet</option>
                                <option value="other">Lainnya</option>
                            </select>
                            <input type="number" step="100" min="0" name="opening_balance" value="0" placeholder="Saldo awal" class="rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                        </div>
                        <button type="submit" class="w-full rounded-full bg-[#111214] text-white py-2 text-xs font-bold hover:bg-neutral-800">
                            Simpan Akun Kas
                        </button>
                    </form>
                </x-bento-card>
            @endif
        </div>
    </div>

    <!-- Immutable Ledger History (Landscape Table + Portrait Cards) -->
    <x-bento-card padding="p-0 overflow-hidden">
        <div class="p-5 border-b border-neutral-100">
            <h2 class="text-base font-extrabold text-[#111214]">Buku Besar Mutasi Kas (Audit Trail)</h2>
            <p class="text-xs text-neutral-500">Setiap perubahan saldo tercatat kronologis beserta saldo sebelum dan sesudah.</p>
        </div>

        @if ($movements->isEmpty())
            <div class="p-8 text-center text-sm text-neutral-500">Belum ada mutasi kas tercatat.</div>
        @else
            <!-- Desktop Landscape Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-neutral-100 text-[11px] uppercase tracking-wider text-neutral-400">
                            <th class="py-3.5 px-5">Waktu</th>
                            <th class="py-3.5 px-4">Akun Kas</th>
                            <th class="py-3.5 px-4">Jenis Mutasi</th>
                            <th class="py-3.5 px-4">Keterangan / Alasan</th>
                            <th class="py-3.5 px-4 text-right">Nominal</th>
                            <th class="py-3.5 px-5 text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($movements as $m)
                            <tr class="hover:bg-neutral-50/80">
                                <td class="py-3.5 px-5 text-xs text-neutral-500 whitespace-nowrap">{{ $m->occurred_at?->format('d M Y H:i') }}</td>
                                <td class="py-3.5 px-4 font-semibold text-xs">{{ $m->cashAccount->name }}</td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $m->direction === \App\Enums\CashMovementDirection::In ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $m->movement_type->label() }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-neutral-700">
                                    {{ $m->reason ?? '-' }}
                                    @if ($m->transaction)
                                        <a href="{{ route('groups.transactions.show', [$group, $m->transaction]) }}" class="ml-1 font-mono font-bold text-[#111214] underline">
                                            {{ $m->transaction->reference_code }}
                                        </a>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-extrabold tabular-nums {{ $m->direction === \App\Enums\CashMovementDirection::In ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $m->direction === \App\Enums\CashMovementDirection::In ? '+' : '-' }}{{ \App\Support\Money::format($m->amount, $group->currency) }}
                                </td>
                                <td class="py-3.5 px-5 text-right font-bold tabular-nums text-[#111214]">
                                    {{ \App\Support\Money::format($m->balance_after, $group->currency) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Portrait Cards -->
            <div class="md:hidden divide-y divide-neutral-100">
                @foreach ($movements as $m)
                    <div class="p-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $m->direction === \App\Enums\CashMovementDirection::In ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $m->movement_type->label() }}
                            </span>
                            <span class="text-sm font-extrabold tabular-nums {{ $m->direction === \App\Enums\CashMovementDirection::In ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $m->direction === \App\Enums\CashMovementDirection::In ? '+' : '-' }}{{ \App\Support\Money::format($m->amount, $group->currency) }}
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-[#111214]">{{ $m->reason ?? '-' }} · {{ $m->cashAccount->name }}</p>
                        <div class="flex items-center justify-between text-[11px] text-neutral-500">
                            <span>{{ $m->occurred_at?->format('d M Y H:i') }}</span>
                            <span class="font-bold text-[#111214] tabular-nums">Saldo: {{ \App\Support\Money::format($m->balance_after, $group->currency) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-bento-card>

    <div>{{ $movements->links() }}</div>
</div>
@endsection
