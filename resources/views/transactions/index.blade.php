@extends('layouts.app')

@section('title', 'Riwayat Transaksi — '.$group->name)
@section('page_title', 'Riwayat Transaksi')

@section('content')
<x-group-header :group="$group" active="transactions" :role="$role" />

<div class="space-y-4">
    <!-- Clean Search Bar + Collapsible Detailed Filters -->
    <x-bento-card padding="p-4">
        <form
            method="GET"
            action="{{ route('groups.transactions.index', $group) }}"
            data-ajax-filter-form
            data-target="#transactions-list-container"
            class="space-y-3"
        >
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-6">
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama transaksi atau kode referensi..." class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm outline-none focus:border-[#111214]">
                </div>
                <div class="sm:col-span-3">
                    <select name="type" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                        <option value="">Semua Jenis</option>
                        @foreach ($types as $t)
                            <option value="{{ $t->value }}" @selected($filters['type'] === $t->value)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <select name="status" class="w-full rounded-2xl border border-neutral-300 px-3.5 py-2.5 text-sm bg-white">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <details class="pt-1">
                <summary class="cursor-pointer text-xs font-bold text-neutral-500 hover:text-[#111214]">Filter Lanjutan (Kategori, Anggota & Tanggal)</summary>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3">
                    <select name="category_id" class="w-full rounded-2xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected((string) $filters['category_id'] === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select name="member_id" class="w-full rounded-2xl border border-neutral-300 px-3 py-2 text-xs bg-white">
                        <option value="">Semua Anggota</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}" @selected((string) $filters['member_id'] === (string) $m->id)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" title="Dari Tanggal" class="w-full rounded-2xl border border-neutral-300 px-3 py-2 text-xs">
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" title="Sampai Tanggal" class="w-full rounded-2xl border border-neutral-300 px-3 py-2 text-xs">
                </div>
            </details>
        </form>
    </x-bento-card>

    <div id="transactions-list-container">
        @include('transactions.partials.list', ['group' => $group, 'transactions' => $transactions])
    </div>
</div>
@endsection
