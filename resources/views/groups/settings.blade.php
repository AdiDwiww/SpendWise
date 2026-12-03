@extends('layouts.app')

@section('title', 'Pengaturan — '.$group->name)
@section('page_title', 'Pengaturan Grup')

@section('content')
<x-group-header :group="$group" active="settings" :role="$role" />

@php
    $isOwner = $role === \App\Enums\GroupRole::Owner;
    $settings = $group->settings;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Group Info Form -->
    <div class="lg:col-span-6 space-y-6">
        <x-bento-card>
            <h2 class="text-base font-extrabold text-[#111214]">Informasi Grup</h2>

            @if ($errors->any())
                <div class="mt-3 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 space-y-1">
                    <p class="font-bold">Gagal menyimpan perubahan grup:</p>
                    @foreach ($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('groups.update', $group) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-bold text-[#111214] mb-1">Nama Grup</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $group->name) }}" @disabled(! $isOwner) required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm disabled:bg-neutral-100">
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-[#111214] mb-1">Deskripsi</label>
                    <textarea id="description" name="description" rows="2" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm disabled:bg-neutral-100">{{ old('description', $group->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="type" class="block text-xs font-bold text-[#111214] mb-1">Jenis Grup</label>
                        <select id="type" name="type" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm bg-white disabled:bg-neutral-100">
                            @foreach ($groupTypes as $gt)
                                <option value="{{ $gt->value }}" @selected(old('type', $group->type->value) === $gt->value)>{{ $gt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="privacy" class="block text-xs font-bold text-[#111214] mb-1">Privasi</label>
                        <select id="privacy" name="privacy" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm bg-white disabled:bg-neutral-100">
                            <option value="invite_only" @selected(old('privacy', $group->privacy) === 'invite_only')>Kode & Undangan</option>
                            <option value="private" @selected(old('privacy', $group->privacy) === 'private')>Privat</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="duration_type" class="block text-xs font-bold text-[#111214] mb-1">Durasi</label>
                        <select id="duration_type" name="duration_type" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm bg-white disabled:bg-neutral-100">
                            @foreach ($durationTypes as $dt)
                                <option value="{{ $dt->value }}" @selected(old('duration_type', $group->duration_type->value) === $dt->value)>{{ $dt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="block text-xs font-bold text-[#111214] mb-1">Tanggal Mulai</label>
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date', $group->start_date?->format('Y-m-d')) }}" @disabled(! $isOwner) required class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm disabled:bg-neutral-100">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-bold text-[#111214] mb-1">Tanggal Selesai</label>
                        <input id="end_date" type="date" name="end_date" value="{{ old('end_date', $group->end_date?->format('Y-m-d')) }}" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm disabled:bg-neutral-100">
                    </div>
                </div>

                <div>
                    <label for="budget_amount" class="block text-xs font-bold text-[#111214] mb-1">Target Anggaran Grup (Rp)</label>
                    <input id="budget_amount" type="number" step="100" min="0" name="budget_amount" value="{{ old('budget_amount', $group->budget_amount) }}" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm disabled:bg-neutral-100">
                </div>

                @if ($isOwner)
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 py-2 border-t border-b border-neutral-100" data-image-upload-widget>
                        <input type="hidden" name="remove_photo" data-image-remove-input value="0">

                        <div class="shrink-0">
                            <img
                                src="{{ $group->photoUrl() ?? '' }}"
                                alt="{{ $group->name }}"
                                data-image-preview
                                data-original-src="{{ $group->photoUrl() ?? '' }}"
                                class="w-16 h-16 rounded-2xl object-cover border border-neutral-200 bg-neutral-100 {{ $group->photoUrl() ? '' : 'hidden' }}"
                            >
                            <div
                                data-image-fallback
                                class="w-16 h-16 rounded-2xl bg-[#D4F542] border border-[#111214]/15 text-[#111214] flex items-center justify-center font-extrabold text-xl {{ $group->photoUrl() ? 'hidden' : '' }}"
                            >
                                {{ strtoupper(mb_substr($group->name, 0, 2)) }}
                            </div>
                        </div>

                        <div class="space-y-2 min-w-0 flex-1">
                            <label for="photo" class="block text-xs font-bold text-[#111214]">Foto Grup</label>
                            <div class="flex flex-wrap items-center gap-2">
                                <input
                                    id="photo"
                                    type="file"
                                    name="photo"
                                    accept="image/*"
                                    data-image-input
                                    class="text-xs text-neutral-600 file:mr-3 file:rounded-full file:border-0 file:bg-[#D4F542] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-[#111214] hover:file:bg-[#C6EC27]"
                                >
                                <button type="button" data-image-cancel class="hidden rounded-full border border-neutral-300 bg-white px-3 py-1 text-xs font-semibold text-neutral-700 hover:border-[#111214]">
                                    Batal Ganti
                                </button>
                                @if ($group->photo_path)
                                    <button type="button" data-image-remove class="rounded-full border border-rose-300 bg-white px-3 py-1 text-xs font-bold text-rose-600 hover:bg-rose-50 transition">
                                        Hapus Foto
                                    </button>
                                @endif
                            </div>
                            <p data-image-hint class="hidden text-[11px] font-semibold text-amber-700"></p>
                            @error('photo') <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button type="submit" class="rounded-full bg-[#111214] text-white px-6 py-2.5 text-sm font-bold hover:bg-neutral-800 transition">
                        Simpan Informasi Grup
                    </button>
                @endif
            </form>
        </x-bento-card>

        @if ($isOwner)
            <x-bento-card class="border-rose-200 space-y-4">
                <h2 class="text-base font-extrabold text-[#111214]">Arsip & Penghapusan Grup</h2>
                <div class="flex flex-wrap items-center gap-3">
                    @if (! $group->isArchived())
                        <form method="POST" action="{{ route('groups.archive', $group) }}" data-confirm="Grup akan masuk mode arsip (hanya-baca). Riwayat transaksi tetap terjaga." data-confirm-title="Arsipkan Grup">
                            @csrf
                            <button type="submit" class="rounded-full bg-amber-400 text-[#111214] px-5 py-2 text-xs font-bold hover:bg-amber-300 transition">
                                Arsipkan Grup
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('groups.unarchive', $group) }}">
                            @csrf
                            <button type="submit" class="rounded-full bg-[#D4F542] text-[#111214] px-5 py-2 text-xs font-bold">
                                Aktifkan Kembali
                            </button>
                        </form>
                    @endif

                    @if (! $hasTransactions)
                        <form method="POST" action="{{ route('groups.destroy', $group) }}" data-confirm="Hapus permanen grup ini? Aksi tidak dapat dibatalkan." data-confirm-title="Hapus Grup">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-rose-300 text-rose-600 px-5 py-2 text-xs font-bold hover:bg-rose-50 transition">
                                Hapus Grup
                            </button>
                        </form>
                    @else
                        <span class="text-xs text-neutral-500">Grup memiliki transaksi sehingga dilindungi dari hapus permanen (gunakan Arsipkan).</span>
                    @endif
                </div>
            </x-bento-card>
        @endif
    </div>

    <!-- Financial Mode & Permissions -->
    <div class="lg:col-span-6">
        <x-bento-card>
            <h2 class="text-base font-extrabold text-[#111214]">Mode Keuangan & Hak Akses Anggota</h2>
            <p class="text-xs text-neutral-500 mt-0.5">Ubah perilaku grup kapan saja tanpa kehilangan data lama.</p>

            <form method="POST" action="{{ route('groups.settings.update', $group) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="financial_mode" class="block text-xs font-bold text-[#111214] mb-1">Mode Keuangan</label>
                    <select id="financial_mode" name="financial_mode" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm bg-white disabled:bg-neutral-100">
                        @foreach ($financialModes as $fm)
                            <option value="{{ $fm->value }}" @selected($group->financial_mode === $fm)>{{ $fm->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="default_split_method" class="block text-xs font-bold text-[#111214] mb-1">Metode Split Default</label>
                    <select id="default_split_method" name="default_split_method" @disabled(! $isOwner) class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm bg-white disabled:bg-neutral-100">
                        @foreach ($splitMethods as $sm)
                            <option value="{{ $sm->value }}" @selected($settings?->default_split_method === $sm)>{{ $sm->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-2.5 pt-2">
                    @php
                        $toggles = [
                            ['name' => 'enable_split_bill', 'label' => 'Aktifkan Modul Split Bill', 'val' => $settings?->enable_split_bill],
                            ['name' => 'enable_cash_management', 'label' => 'Aktifkan Modul Kas Grup & Buku Besar', 'val' => $settings?->enable_cash_management],
                            ['name' => 'enable_reimbursement', 'label' => 'Aktifkan Modul Pengajuan Reimbursement', 'val' => $settings?->enable_reimbursement],
                            ['name' => 'allow_member_create_expense', 'label' => 'Izinkan Anggota Biasa Mencatat Pengeluaran', 'val' => $settings?->allow_member_create_expense],
                            ['name' => 'require_expense_approval', 'label' => 'Wajib Persetujuan Bendahara/Owner untuk Pengeluaran Anggota', 'val' => $settings?->require_expense_approval],
                            ['name' => 'allow_member_invite', 'label' => 'Izinkan Anggota Mengundang Orang Baru', 'val' => $settings?->allow_member_invite],
                            ['name' => 'allow_negative_cash', 'label' => 'Izinkan Saldo Kas Grup Menjadi Negatif (Overdraft)', 'val' => $settings?->allow_negative_cash],
                        ];
                    @endphp
                    @foreach ($toggles as $t)
                        <label class="flex items-center justify-between gap-3 rounded-2xl border border-neutral-200 px-4 py-3 text-xs font-semibold cursor-pointer">
                            <span>{{ $t['label'] }}</span>
                            <input type="hidden" name="{{ $t['name'] }}" value="0">
                            <input type="checkbox" name="{{ $t['name'] }}" value="1" @checked($t['val']) @disabled(! $isOwner) class="w-4 h-4 accent-[#111214]">
                        </label>
                    @endforeach
                </div>

                @if ($isOwner)
                    <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-6 py-2.5 text-sm font-extrabold transition">
                        Simpan Pengaturan Fitur
                    </button>
                @endif
            </form>
        </x-bento-card>
    </div>
</div>
@endsection
