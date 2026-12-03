@extends('layouts.app')

@section('title', 'Buat Grup Baru — SpendWise')
@section('page_title', 'Buat Grup Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div>
        <a href="{{ route('groups.index') }}" class="text-xs font-bold text-neutral-500 hover:text-[#111214]">← Kembali ke Grup Saya</a>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#111214] mt-2">Buat Grup Baru</h1>
        <p class="text-sm text-neutral-500 mt-1">Isi nama grup dan pilih tujuan penggunaannya—pengaturan teknis otomatis menyesuaikan.</p>
    </div>

    <form method="POST" action="{{ route('groups.store') }}" enctype="multipart/form-data" class="space-y-4" id="create-group-form">
        @csrf

        <!-- Simple Primary Setup -->
        <x-bento-card class="space-y-5">
            <div>
                <label for="name" class="block text-xs font-bold text-[#111214] mb-1.5">1. Nama Grup <span class="text-rose-600">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Contoh: Trip Bandung / Kepanitiaan TechFest / Makan Tim" class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm font-medium focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none">
                @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-[#111214] mb-2">2. Grup ini untuk keperluan apa?</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    @foreach ($groupTypes as $gt)
                        <label class="cursor-pointer rounded-2xl border border-neutral-200 p-3.5 hover:border-[#111214] transition has-[:checked]:bg-[#D4F542]/40 has-[:checked]:border-[#111214]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#111214]">{{ $gt->label() }}</span>
                                <input type="radio" name="type" value="{{ $gt->value }}" data-suggested-mode="{{ $gt->defaultFinancialMode()->value }}" @checked(old('type', 'split_bill') === $gt->value) class="accent-[#111214]">
                            </div>
                            <p class="text-[11px] text-neutral-600 mt-1 leading-snug">{{ $gt->description() }}</p>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label for="budget_amount" class="block text-xs font-bold text-[#111214] mb-1.5">Target Anggaran (Opsional)</label>
                    <input id="budget_amount" type="number" step="100" min="0" name="budget_amount" value="{{ old('budget_amount') }}" placeholder="Contoh: 3000000" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm tabular-nums">
                </div>
                <div data-opening-balance-wrap>
                    <label for="opening_balance" class="block text-xs font-bold text-[#111214] mb-1.5">Saldo Kas Awal (Opsional)</label>
                    <input id="opening_balance" type="number" step="100" min="0" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm tabular-nums">
                </div>
            </div>
        </x-bento-card>

        <!-- Progressive Disclosure: Optional Advanced Settings -->
        <details class="group rounded-3xl bg-white border border-neutral-200/90">
            <summary class="cursor-pointer list-none px-5 sm:px-6 py-4 flex items-center justify-between text-sm font-bold text-[#111214]">
                <span>Opsi Lanjutan (Mode Keuangan, Tanggal, Foto & Hak Akses)</span>
                <span class="text-xs font-semibold text-neutral-500 group-open:hidden">Buka ▾</span>
                <span class="text-xs font-semibold text-neutral-500 hidden group-open:inline">Tutup ▴</span>
            </summary>

            <div class="px-5 sm:px-6 pb-6 pt-2 border-t border-neutral-100 space-y-5">
                <div>
                    <label class="block text-xs font-bold text-[#111214] mb-2">Mode Pengelolaan Keuangan</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @foreach ($financialModes as $fm)
                            <label class="cursor-pointer rounded-2xl border border-neutral-200 p-3 hover:border-[#111214] transition has-[:checked]:bg-[#111214] has-[:checked]:text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold">{{ $fm->label() }}</span>
                                    <input type="radio" name="financial_mode" value="{{ $fm->value }}" @checked(old('financial_mode', 'split_only') === $fm->value) class="accent-[#D4F542]">
                                </div>
                                <p class="text-[11px] opacity-75 mt-1">{{ $fm->description() }}</p>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="description" class="block text-xs font-bold text-[#111214] mb-1">Deskripsi Grup</label>
                        <textarea id="description" name="description" rows="2" placeholder="Catatan tambahan tentang grup..." class="w-full rounded-2xl border border-neutral-300 px-4 py-2 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div data-image-upload-widget class="space-y-2">
                        <label for="photo" class="block text-xs font-bold text-[#111214] mb-1">Foto Grup</label>
                        <div class="flex items-center gap-3">
                            <img src="" alt="Pratinjau foto grup" data-image-preview data-original-src="" class="hidden w-12 h-12 rounded-2xl object-cover border border-neutral-200">
                            <input id="photo" type="file" name="photo" accept="image/*" data-image-input class="text-xs text-neutral-600 file:mr-3 file:rounded-full file:border-0 file:bg-[#D4F542] file:px-3 py-1.5 file:text-xs file:font-bold">
                        </div>
                        <p data-image-hint class="hidden text-[11px] font-semibold text-amber-700"></p>
                    </div>

                    <div>
                        <label for="privacy" class="block text-xs font-bold text-[#111214] mb-1">Privasi</label>
                        <select id="privacy" name="privacy" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2 text-sm bg-white">
                            <option value="invite_only" @selected(old('privacy', 'invite_only') === 'invite_only')>Kode Undangan & Tautan</option>
                            <option value="private" @selected(old('privacy') === 'private')>Privat</option>
                        </select>
                    </div>

                    <div>
                        <label for="duration_type" class="block text-xs font-bold text-[#111214] mb-1">Durasi</label>
                        <select id="duration_type" name="duration_type" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2 text-sm bg-white">
                            @foreach ($durationTypes as $dt)
                                <option value="{{ $dt->value }}" @selected(old('duration_type', 'ongoing') === $dt->value)>{{ $dt->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="cash_account_name" class="block text-xs font-bold text-[#111214] mb-1">Nama Akun Kas</label>
                        <input id="cash_account_name" type="text" name="cash_account_name" value="{{ old('cash_account_name', 'Kas Utama') }}" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label for="start_date" class="block text-xs font-bold text-[#111214] mb-1">Tanggal Mulai</label>
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label for="end_date" class="block text-xs font-bold text-[#111214] mb-1">Tanggal Selesai</label>
                        <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="enable_split_bill" value="0">
                        <input type="checkbox" name="enable_split_bill" value="1" @checked(old('enable_split_bill', true)) class="accent-[#111214]">
                        <span class="font-semibold">Aktifkan Split Bill</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="enable_cash_management" value="0">
                        <input type="checkbox" name="enable_cash_management" value="1" @checked(old('enable_cash_management', false)) class="accent-[#111214]">
                        <span class="font-semibold">Aktifkan Kas Grup</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="enable_reimbursement" value="0">
                        <input type="checkbox" name="enable_reimbursement" value="1" @checked(old('enable_reimbursement', false)) class="accent-[#111214]">
                        <span class="font-semibold">Aktifkan Reimbursement</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="require_expense_approval" value="0">
                        <input type="checkbox" name="require_expense_approval" value="1" @checked(old('require_expense_approval', false)) class="accent-[#111214]">
                        <span class="font-semibold">Wajib Persetujuan Bendahara</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="allow_member_create_expense" value="0">
                        <input type="checkbox" name="allow_member_create_expense" value="1" @checked(old('allow_member_create_expense', true)) class="accent-[#111214]">
                        <span class="font-semibold">Anggota Bisa Catat Belanja</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 p-3 text-xs cursor-pointer">
                        <input type="hidden" name="allow_member_invite" value="0">
                        <input type="checkbox" name="allow_member_invite" value="1" @checked(old('allow_member_invite', true)) class="accent-[#111214]">
                        <span class="font-semibold">Anggota Bisa Undang</span>
                    </label>
                </div>
            </div>
        </details>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('groups.index') }}" class="rounded-full border border-neutral-300 bg-white px-5 py-3 text-sm font-semibold text-[#111214]">Batal</a>
            <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-7 py-3 text-sm font-extrabold transition">
                Buat Grup →
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('create-group-form');
    if (!form) return;

    const openingWrap = form.querySelector('[data-opening-balance-wrap]');

    function applySuggestedMode(suggested) {
        const modeRadio = form.querySelector(`input[name="financial_mode"][value="${suggested}"]`);
        if (modeRadio) modeRadio.checked = true;

        const splitCb = form.querySelector('input[type="checkbox"][name="enable_split_bill"]');
        const cashCb = form.querySelector('input[type="checkbox"][name="enable_cash_management"]');
        const reimbCb = form.querySelector('input[type="checkbox"][name="enable_reimbursement"]');
        const approvalCb = form.querySelector('input[type="checkbox"][name="require_expense_approval"]');

        if (suggested === 'split_only') {
            if (splitCb) splitCb.checked = true;
            if (cashCb) cashCb.checked = false;
            if (reimbCb) reimbCb.checked = false;
            if (approvalCb) approvalCb.checked = false;
            if (openingWrap) openingWrap.classList.add('opacity-50');
        } else if (suggested === 'cash_treasury') {
            if (splitCb) splitCb.checked = false;
            if (cashCb) cashCb.checked = true;
            if (reimbCb) reimbCb.checked = true;
            if (approvalCb) approvalCb.checked = true;
            if (openingWrap) openingWrap.classList.remove('opacity-50');
        } else {
            if (splitCb) splitCb.checked = true;
            if (cashCb) cashCb.checked = true;
            if (reimbCb) reimbCb.checked = true;
            if (approvalCb) approvalCb.checked = false;
            if (openingWrap) openingWrap.classList.remove('opacity-50');
        }
    }

    form.querySelectorAll('input[name="type"]').forEach((radio) => {
        radio.addEventListener('change', () => applySuggestedMode(radio.dataset.suggestedMode));
        if (radio.checked) {
            applySuggestedMode(radio.dataset.suggestedMode);
        }
    });
});
</script>
@endsection
