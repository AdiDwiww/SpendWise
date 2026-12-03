@extends('layouts.app')

@php
    $canManage = $role?->canManageFinances() ?? false;
    $settings = $group->settings;
    $isReimbursementIntent = ($intent ?? '') === 'reimbursement' && ($settings?->enable_reimbursement ?? false);
    $isSplitIntent = ($intent ?? '') === 'split' && ($settings?->enable_split_bill ?? true);
    $isSpecialIntent = $isReimbursementIntent || $isSplitIntent;
    $isSplitOnly = $group->financial_mode === \App\Enums\FinancialMode::SplitOnly;

    $hasEligible = $isSpecialIntent && $eligibleTransactions->isNotEmpty();
    $defaultPanel = $hasEligible ? 'existing' : 'new';

    $activeType = $isSpecialIntent ? 'expense' : old('type', $defaultType);

    $groupDefaultSplit = $settings?->default_split_method?->value ?? 'equal';
    if ($isSplitIntent && $groupDefaultSplit === 'none') {
        $groupDefaultSplit = 'equal';
    }

    $defaultSplit = $isReimbursementIntent
        ? 'none'
        : old('split_method', $isSplitIntent ? $groupDefaultSplit : ($isSplitOnly ? 'equal' : 'none'));

    $defaultFunding = $isSpecialIntent
        ? 'personal_money'
        : old('funding_source', ($settings?->enable_cash_management && ! ($settings?->enable_split_bill ?? false)) ? 'group_cash' : 'personal_money');

    $pageLabel = match (true) {
        $isReimbursementIntent => 'Pengajuan Reimbursement',
        $isSplitIntent => 'Tambah Split Bill',
        default => 'Catat Transaksi',
    };

    $activeTab = match (true) {
        $isReimbursementIntent => 'reimbursements',
        $isSplitIntent => 'splits',
        default => 'transactions',
    };
@endphp

@section('title', $pageLabel.' — '.$group->name)
@section('page_title', $pageLabel)

@section('content')
<x-group-header :group="$group" :active="$activeTab" :role="$role" />

<div class="max-w-3xl mx-auto space-y-5">
    @if ($isSpecialIntent)
        <!-- Intent Header Banner + Mode Switcher -->
        <div class="rounded-3xl {{ $isReimbursementIntent ? 'bg-[#111214] text-white' : 'bg-[#D4F542] text-[#111214] border border-[#111214]/15' }} p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full {{ $isReimbursementIntent ? 'bg-[#D4F542] text-[#111214]' : 'bg-[#111214] text-[#D4F542]' }} text-[11px] font-bold">
                    {{ $isReimbursementIntent ? 'Mode Pengajuan Reimbursement' : 'Mode Split Bill' }}
                </span>
                <p class="text-sm font-semibold mt-2">
                    {{ $isReimbursementIntent
                        ? 'Pilih transaksi pribadi Anda yang sudah tercatat, atau buat pengajuan belanja baru.'
                        : 'Pilih transaksi pengeluaran Anda yang belum di-split, atau catat tagihan baru.' }}
                </p>
            </div>
            <a href="{{ route('groups.transactions.create', $group) }}" class="shrink-0 rounded-full {{ $isReimbursementIntent ? 'border border-neutral-700 text-neutral-300 hover:text-white hover:border-white' : 'bg-white border border-[#111214]/20 text-[#111214]' }} px-3.5 py-1.5 text-xs font-bold transition">
                Catat Transaksi Lain
            </a>
        </div>

        <!-- 2-Option Source Switcher: Existing User Transactions vs New -->
        <div data-intent-switcher class="rounded-full bg-white border border-neutral-200 p-1.5 grid grid-cols-2 gap-1.5">
            <button
                type="button"
                data-switch-target="existing"
                class="rounded-full py-2.5 px-4 text-xs sm:text-sm font-bold transition {{ $defaultPanel === 'existing' ? 'bg-[#111214] text-white' : 'bg-transparent text-neutral-600' }}"
            >
                Pilih dari Transaksi Saya ({{ $eligibleTransactions->count() }})
            </button>
            <button
                type="button"
                data-switch-target="new"
                class="rounded-full py-2.5 px-4 text-xs sm:text-sm font-bold transition {{ $defaultPanel === 'new' ? 'bg-[#111214] text-white' : 'bg-transparent text-neutral-600' }}"
            >
                + Buat Transaksi Baru
            </button>
        </div>

        <!-- PANEL 1: Convert Existing Transaction by Current User -->
        <div data-intent-panel="existing" class="{{ $defaultPanel === 'existing' ? '' : 'hidden' }}">
            @if ($eligibleTransactions->isEmpty())
                <x-bento-card class="text-center space-y-3 py-8">
                    <p class="text-base font-extrabold text-[#111214]">
                        {{ $isSplitIntent ? 'Belum ada transaksi Anda yang belum di-split' : 'Belum ada pengeluaran pribadi Anda yang siap diajukan reimbursement' }}
                    </p>
                    <p class="text-xs text-neutral-500 max-w-md mx-auto">
                        {{ $isSplitIntent
                            ? 'Semua pengeluaran yang Anda buat di grup ini sudah dibagi, atau Anda belum mencatat transaksi sebelumnya.'
                            : 'Hanya transaksi pengeluaran pakai uang pribadi buatan Anda yang belum memiliki pengajuan reimbursement yang tampil di sini.' }}
                    </p>
                </x-bento-card>
            @elseif ($isSplitIntent)
                <form method="POST" action="{{ route('groups.splits.from-transaction', $group) }}" data-existing-split-form class="space-y-5">
                    @csrf

                    <x-bento-card class="space-y-3">
                        <div>
                            <h2 class="text-base font-extrabold text-[#111214]">1. Pilih Transaksi Anda yang Belum Di-Split</h2>
                            <p class="text-xs text-neutral-500">Hanya menampilkan pengeluaran yang Anda buat sendiri dan belum dibagi.</p>
                        </div>

                        <div class="divide-y divide-neutral-100 border border-neutral-200 rounded-2xl overflow-hidden">
                            @foreach ($eligibleTransactions as $idx => $txn)
                                <label class="flex items-center justify-between gap-3 p-3.5 sm:px-4 cursor-pointer bg-white hover:bg-neutral-50 has-[:checked]:bg-[#D4F542]/25 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input
                                            type="radio"
                                            name="transaction_id"
                                            value="{{ $txn->id }}"
                                            data-amount="{{ (float) $txn->amount }}"
                                            @checked((string) old('transaction_id', $eligibleTransactions->first()?->id) === (string) $txn->id)
                                            class="w-4 h-4 accent-[#111214] shrink-0"
                                        >
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-[#111214] truncate">{{ $txn->title }}</p>
                                            <p class="text-[11px] text-neutral-500">
                                                {{ $txn->transaction_date->format('d M Y') }} ·
                                                {{ $txn->category?->name ?? 'Umum' }} ·
                                                Pembayar: {{ $txn->payer?->name ?? $txn->funding_source->label() }}
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-[#111214] shrink-0">
                                        {{ \App\Support\Money::format($txn->amount, $group->currency) }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </x-bento-card>

                    <x-bento-card>
                        @include('transactions.partials.split-participants', [
                            'members' => $members,
                            'splitMethods' => $splitMethods,
                            'defaultSplit' => $groupDefaultSplit,
                            'hideNone' => true,
                            'title' => '2. Tentukan Pembagian (Split Bill)',
                            'subtitle' => 'Pilih metode bagi dan peserta yang menanggung transaksi terpilih.',
                        ])
                    </x-bento-card>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('groups.splits.index', $group) }}" class="rounded-full border border-neutral-300 bg-white px-5 py-3 text-sm font-semibold">Batal</a>
                        <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-7 py-3 text-sm font-extrabold transition">
                            Terapkan Split Bill →
                        </button>
                    </div>
                </form>
            @elseif ($isReimbursementIntent)
                <form method="POST" action="{{ route('groups.reimbursements.from-transaction', $group) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <x-bento-card class="space-y-3">
                        <div>
                            <h2 class="text-base font-extrabold text-[#111214]">1. Pilih Transaksi Pribadi Anda</h2>
                            <p class="text-xs text-neutral-500">Menampilkan pengeluaran uang pribadi buatan Anda yang belum diajukan reimbursement.</p>
                        </div>

                        <div class="divide-y divide-neutral-100 border border-neutral-200 rounded-2xl overflow-hidden">
                            @foreach ($eligibleTransactions as $txn)
                                <label class="flex items-center justify-between gap-3 p-3.5 sm:px-4 cursor-pointer bg-white hover:bg-neutral-50 has-[:checked]:bg-[#D4F542]/25 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input
                                            type="radio"
                                            name="transaction_id"
                                            value="{{ $txn->id }}"
                                            @checked((string) old('transaction_id', $eligibleTransactions->first()?->id) === (string) $txn->id)
                                            class="w-4 h-4 accent-[#111214] shrink-0"
                                        >
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-[#111214] truncate">{{ $txn->title }}</p>
                                            <p class="text-[11px] text-neutral-500">
                                                {{ $txn->transaction_date->format('d M Y') }} ·
                                                {{ $txn->category?->name ?? 'Umum' }} ·
                                                {{ $txn->attachments_count }} lampiran bukti
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-sm font-extrabold tabular-nums text-[#111214] shrink-0">
                                        {{ \App\Support\Money::format($txn->amount, $group->currency) }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </x-bento-card>

                    <x-bento-card class="space-y-4">
                        <h2 class="text-base font-extrabold text-[#111214]">2. Bukti & Catatan Pengajuan (Opsional)</h2>
                        <div>
                            <label for="reimb_attachments" class="block text-xs font-bold text-[#111214] mb-1">Tambahkan Bukti Struk / Nota (Jika belum ada)</label>
                            <input id="reimb_attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-neutral-600 file:mr-3 file:rounded-full file:border-0 file:bg-[#111214] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-white">
                        </div>
                        <div>
                            <label for="reimb_notes" class="block text-xs font-bold text-[#111214] mb-1">Catatan untuk Bendahara</label>
                            <input id="reimb_notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Nomor rekening / e-wallet tujuan transfer..." class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                        </div>
                    </x-bento-card>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('groups.reimbursements.index', $group) }}" class="rounded-full border border-neutral-300 bg-white px-5 py-3 text-sm font-semibold">Batal</a>
                        <button type="submit" class="rounded-full bg-[#111214] hover:bg-neutral-800 text-white px-7 py-3 text-sm font-extrabold transition">
                            Ajukan Reimbursement Transaksi Ini →
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    <!-- PANEL 2 (or Default Normal Form): Create New Transaction -->
    <div @if ($isSpecialIntent) data-intent-panel="new" class="{{ $defaultPanel === 'new' ? '' : 'hidden' }}" @endif>
        <form method="POST" action="{{ route('groups.transactions.store', $group) }}" enctype="multipart/form-data" data-transaction-form class="space-y-5">
            @csrf
            <input type="hidden" name="intent" value="{{ $intent ?? '' }}">

            @if ($isReimbursementIntent)
                <input type="hidden" name="type" value="expense">
                <input type="hidden" name="funding_source" value="personal_money">
                <input type="hidden" name="request_reimbursement" value="1">
            @elseif ($isSplitIntent)
                <input type="hidden" name="type" value="expense">
                <input type="hidden" name="funding_source" value="personal_money">
                <input type="hidden" name="request_reimbursement" value="0">
            @elseif ($canManage)
                <div class="rounded-3xl bg-white border border-neutral-200/90 p-2 grid grid-cols-2 sm:grid-cols-4 gap-1.5" role="radiogroup" aria-label="Jenis Transaksi">
                    @php
                        $typeOptions = [
                            ['value' => 'expense', 'label' => 'Pengeluaran', 'desc' => 'Belanja / biaya'],
                            ['value' => 'income', 'label' => 'Pemasukan Kas', 'desc' => 'Dana masuk / sponsor'],
                            ['value' => 'contribution', 'label' => 'Kontribusi', 'desc' => 'Setoran anggota'],
                            ['value' => 'adjustment', 'label' => 'Penyesuaian', 'desc' => 'Koreksi saldo audit'],
                        ];
                    @endphp
                    @foreach ($typeOptions as $opt)
                        <label class="cursor-pointer rounded-2xl px-3 py-2.5 text-center transition border border-transparent hover:bg-neutral-50 has-[:checked]:bg-[#111214] has-[:checked]:text-white">
                            <input type="radio" name="type" value="{{ $opt['value'] }}" @checked($activeType === $opt['value']) class="sr-only">
                            <span class="block text-xs font-extrabold">{{ $opt['label'] }}</span>
                            <span class="block text-[10px] opacity-70 mt-0.5">{{ $opt['desc'] }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <input type="hidden" name="type" value="expense">
            @endif

            <!-- 1. Detail Transaksi -->
            <x-bento-card class="space-y-4">
                <div>
                    <h2 @unless ($isSpecialIntent) data-detail-heading @endunless class="text-base font-extrabold text-[#111214]">
                        @if ($isReimbursementIntent)
                            Detail Pengajuan Reimbursement
                        @elseif ($isSplitIntent)
                            Detail Tagihan Split Bill Baru
                        @else
                            Detail Pengeluaran
                        @endif
                    </h2>
                    <p @unless ($isSpecialIntent) data-detail-subtitle @endunless class="text-xs text-neutral-500 mt-0.5">
                        @if ($isReimbursementIntent)
                            Isi rincian pembelian baru yang menggunakan dana pribadi Anda untuk diganti dari kas grup.
                        @elseif ($isSplitIntent)
                            Masukkan nama tagihan baru, total nominal, dan siapa yang menalangi pembayaran di awal.
                        @else
                            Catat biaya atau belanja yang dikeluarkan grup maupun anggota.
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="title" class="block text-xs font-bold text-[#111214] mb-1">
                            <span @unless ($isSpecialIntent) data-title-label @endunless>
                                @if ($isReimbursementIntent)
                                    Barang / Keperluan yang Dibeli
                                @elseif ($isSplitIntent)
                                    Nama Tagihan Split Bill
                                @else
                                    Untuk Keperluan Apa?
                                @endif
                            </span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="title"
                            type="text"
                            name="title"
                            value="{{ old('title') }}"
                            required
                            placeholder="{{ $isReimbursementIntent ? 'Contoh: Pembelian Banner & Perlengkapan Lomba' : ($isSplitIntent ? 'Contoh: Makan Malam Bersama / Tiket Masuk' : 'Contoh: Makan Malam Tim / Beli Perlengkapan') }}"
                            class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none"
                        >
                        @error('title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="amount" class="block text-xs font-bold text-[#111214] mb-1">
                            {{ $isReimbursementIntent ? 'Nominal yang Diajukan (Rp)' : ($isSplitIntent ? 'Total Tagihan (Rp)' : 'Nominal (Rp)') }} <span class="text-rose-600">*</span>
                        </label>
                        <input id="amount" type="number" step="1" min="1" name="amount" value="{{ old('amount') }}" required placeholder="150000" class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-base font-extrabold tabular-nums focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none">
                        @error('amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="transaction_date" class="block text-xs font-bold text-[#111214] mb-1">
                            {{ $isReimbursementIntent ? 'Tanggal Pembelian' : 'Tanggal' }}
                        </label>
                        <input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm">
                    </div>

                    <div data-category-section>
                        <label for="category_id" class="block text-xs font-bold text-[#111214] mb-1">Kategori</label>
                        <select id="category_id" name="category_id" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                            <option value="" data-cat-type="both">Umum / Lainnya</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" data-cat-type="{{ $cat->type }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div data-attachments-section>
                        <label for="attachments" @unless ($isSpecialIntent) data-attachments-label @endunless class="block text-xs font-bold text-[#111214] mb-1">
                            {{ $isReimbursementIntent ? 'Bukti Pembayaran / Struk (Disarankan)' : 'Bukti Struk / Nota (Opsional)' }}
                        </label>
                        <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-neutral-600 pt-1 file:mr-3 file:rounded-full file:border-0 file:bg-[#111214] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-white">
                        @error('attachments.*') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if (! $isSpecialIntent)
                    <div data-adjustment-only class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-neutral-100">
                        <div>
                            <label for="adjustment_direction" class="block text-xs font-bold text-[#111214] mb-1">Arah Penyesuaian</label>
                            <select id="adjustment_direction" name="adjustment_direction" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                                <option value="in" @selected(old('adjustment_direction', 'in') === 'in')>Tambah Saldo (+)</option>
                                <option value="out" @selected(old('adjustment_direction') === 'out')>Kurangi Saldo (-)</option>
                            </select>
                        </div>
                        <div>
                            <label for="notes" class="block text-xs font-bold text-[#111214] mb-1">Alasan Audit Penyesuaian <span class="text-rose-600">*</span></label>
                            <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Wajib isi alasan selisih kas..." class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                            @error('notes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </x-bento-card>

            <!-- 2. Sumber Dana / Pembayar / Pengaju -->
            <x-bento-card class="space-y-4">
                <h2 @unless ($isSpecialIntent) data-funding-heading @endunless class="text-base font-extrabold text-[#111214]">
                    @if ($isReimbursementIntent)
                        Pengaju Penggantian Dana
                    @elseif ($isSplitIntent)
                        Siapa yang Membayar Tagihan?
                    @else
                        Sumber Dana
                    @endif
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if (! $isSpecialIntent && ($settings?->enable_cash_management ?? false))
                        <div data-expense-only>
                            <label for="funding_source" class="block text-xs font-bold text-[#111214] mb-1">Dibayar Menggunakan</label>
                            <select id="funding_source" name="funding_source" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                                @foreach ($fundingSources as $fs)
                                    <option value="{{ $fs->value }}" @selected($defaultFunding === $fs->value)>
                                        {{ $fs->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @elseif (! $isSpecialIntent)
                        <input type="hidden" name="funding_source" value="personal_money">
                    @endif

                    @if (! $isSpecialIntent)
                        <div data-cash-account-section>
                            <label for="cash_account_id" data-cash-label class="block text-xs font-bold text-[#111214] mb-1">Akun Kas</label>
                            <select id="cash_account_id" name="cash_account_id" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                                @forelse ($cashAccounts as $acc)
                                    <option value="{{ $acc->id }}" @selected($acc->is_default)>
                                        {{ $acc->name }} ({{ \App\Support\Money::formatCompact($acc->current_balance, $group->currency) }})
                                    </option>
                                @empty
                                    <option value="">Kas Utama</option>
                                @endforelse
                            </select>
                        </div>
                    @endif

                    <div data-payer-section class="{{ $isSpecialIntent ? 'sm:col-span-2' : '' }}">
                        <label for="paid_by" @unless ($isSpecialIntent) data-payer-label @endunless class="block text-xs font-bold text-[#111214] mb-1">
                            @if ($isReimbursementIntent)
                                Dana Pribadi Milik (Pengaju)
                            @elseif ($isSplitIntent)
                                Dibayar Lebih Dulu Oleh (Payer)
                            @else
                                Siapa yang Membayar?
                            @endif
                        </label>
                        <select id="paid_by" name="paid_by" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                            @foreach ($members as $m)
                                <option value="{{ $m->id }}" @selected((int) old('paid_by', auth()->id()) === (int) $m->id)>
                                    {{ $m->name }} {{ (int) $m->id === (int) auth()->id() ? '(Saya)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if (! $isSpecialIntent && $settings?->enable_reimbursement)
                    <div data-reimburse-section class="pt-1">
                        <label class="flex items-start gap-3 rounded-2xl bg-[#D4F542]/25 border border-[#111214]/15 p-3.5 cursor-pointer">
                            <input type="hidden" name="request_reimbursement" value="0">
                            <input type="checkbox" name="request_reimbursement" value="1" @checked(old('request_reimbursement', $group->financial_mode === \App\Enums\FinancialMode::CashTreasury)) class="mt-0.5 w-4 h-4 accent-[#111214]">
                            <span class="text-xs">
                                <strong class="text-[#111214]">Minta Penggantian Dana (Reimbursement)</strong><br>
                                <span class="text-neutral-600">Bendahara akan memverifikasi dan mengganti uang Anda dari kas grup.</span>
                            </span>
                        </label>
                    </div>
                @endif
            </x-bento-card>

            <!-- 3. Split Bill -->
            @if (! $isReimbursementIntent && ($settings?->enable_split_bill ?? true))
                <x-bento-card data-expense-only>
                    @include('transactions.partials.split-participants', [
                        'members' => $members,
                        'splitMethods' => $splitMethods,
                        'defaultSplit' => $defaultSplit,
                        'hideNone' => $isSplitIntent,
                    ])
                </x-bento-card>
            @else
                <input type="hidden" name="split_method" value="none">
            @endif

            <details class="rounded-3xl bg-white border border-neutral-200/90 px-5 py-3.5">
                <summary class="cursor-pointer text-xs font-bold text-neutral-600">Tambah Catatan / Deskripsi Detail (Opsional)</summary>
                <div class="pt-3">
                    <textarea id="description" name="description" rows="2" placeholder="Catatan tambahan..." class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">{{ old('description') }}</textarea>
                </div>
            </details>

            <div class="flex items-center justify-end gap-3 pt-1">
                <a href="{{ $isReimbursementIntent ? route('groups.reimbursements.index', $group) : ($isSplitIntent ? route('groups.splits.index', $group) : route('groups.transactions.index', $group)) }}" class="rounded-full border border-neutral-300 bg-white px-5 py-3 text-sm font-semibold">Batal</a>
                <button type="submit" @unless ($isSpecialIntent) data-submit-label @endunless class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-7 py-3 text-sm font-extrabold transition">
                    {{ $isReimbursementIntent ? 'Kirim Pengajuan Reimbursement →' : ($isSplitIntent ? 'Simpan Split Bill →' : 'Simpan Pengeluaran →') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
