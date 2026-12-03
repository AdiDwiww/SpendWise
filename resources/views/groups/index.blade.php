@extends('layouts.app')

@section('title', 'Grup Saya — SpendWise')
@section('page_title', 'Grup Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111214]">Ruang Keuangan Grup</h1>
            <p class="text-sm text-neutral-500">Pilih grup untuk mengelola transaksi, split bill, kas, dan laporan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('groups.join.create') }}" class="rounded-full bg-white border border-neutral-300 hover:border-[#111214] px-4 py-2 text-xs sm:text-sm font-semibold transition">
                Gabung Kode
            </a>
            <a href="{{ route('groups.create') }}" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-5 py-2 text-xs sm:text-sm font-extrabold transition">
                + Buat Grup
            </a>
        </div>
    </div>

    <!-- AJAX Filter Bar -->
    <x-bento-card padding="p-4">
        <form
            method="GET"
            action="{{ route('groups.index') }}"
            data-ajax-filter-form
            data-target="#groups-list-container"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3"
        >
            <div class="lg:col-span-6">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau deskripsi grup..."
                    class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm focus:border-[#111214] outline-none"
                >
            </div>
            <div class="lg:col-span-3">
                <select name="type" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm bg-white focus:border-[#111214] outline-none">
                    <option value="">Semua Jenis Grup</option>
                    @foreach ($groupTypes as $gt)
                        <option value="{{ $gt->value }}" @selected($typeFilter === $gt->value)>{{ $gt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <select name="status" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm bg-white focus:border-[#111214] outline-none">
                    <option value="active" @selected($statusFilter === 'active')>Grup Aktif</option>
                    <option value="archived" @selected($statusFilter === 'archived')>Diarsipkan</option>
                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                </select>
            </div>
        </form>
    </x-bento-card>

    <div id="groups-list-container">
        @include('groups.partials.list', ['groups' => $groups])
    </div>
</div>
@endsection
