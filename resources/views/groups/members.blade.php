@extends('layouts.app')

@section('title', 'Anggota — '.$group->name)
@section('page_title', 'Anggota Grup')

@section('content')
<x-group-header :group="$group" active="members" :role="$role" />

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Members List -->
    <div class="lg:col-span-7 space-y-4">
        <x-bento-card padding="p-0 overflow-hidden">
            <div class="p-5 border-b border-neutral-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-[#111214]">Daftar Anggota Aktif ({{ $members->count() }})</h2>
                    <p class="text-xs text-neutral-500">Role berlaku khusus untuk grup ini saja.</p>
                </div>
            </div>

            <div class="divide-y divide-neutral-100">
                @foreach ($members as $member)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-avatar :user="$member->user" size="md" />
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-[#111214] truncate">{{ $member->user->name }}</p>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $member->role === \App\Enums\GroupRole::Owner ? 'bg-[#111214] text-[#D4F542]' : ($member->role === \App\Enums\GroupRole::Treasurer ? 'bg-[#D4F542] text-[#111214]' : 'bg-neutral-100 text-neutral-700') }}">
                                        {{ $member->role->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-neutral-500 truncate">{{ $member->user->email }} · Bergabung {{ $member->joined_at?->format('d M Y') }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($role === \App\Enums\GroupRole::Owner && $member->role !== \App\Enums\GroupRole::Owner && ! $group->isArchived())
                                <form method="POST" action="{{ route('groups.members.role', [$group, $member]) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-full border border-neutral-300 px-3 py-1 text-xs font-semibold bg-white">
                                        <option value="member" @selected($member->role === \App\Enums\GroupRole::Member)>Anggota</option>
                                        <option value="treasurer" @selected($member->role === \App\Enums\GroupRole::Treasurer)>Bendahara</option>
                                    </select>
                                    <button type="submit" class="rounded-full bg-[#111214] text-white px-3 py-1 text-xs font-bold hover:bg-neutral-800">
                                        Simpan
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('groups.members.destroy', [$group, $member]) }}"
                                    data-confirm="Keluarkan {{ $member->user->name }} dari grup?"
                                    data-confirm-title="Keluarkan Anggota"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full border border-rose-300 text-rose-600 hover:bg-rose-50 px-3 py-1 text-xs font-bold">
                                        Keluarkan
                                    </button>
                                </form>
                            @elseif ((int) $member->user_id === (int) auth()->id() && $member->role !== \App\Enums\GroupRole::Owner)
                                <form
                                    method="POST"
                                    action="{{ route('groups.members.destroy', [$group, $member]) }}"
                                    data-confirm="Anda yakin ingin keluar dari grup ini?"
                                    data-confirm-title="Keluar Grup"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full border border-rose-300 text-rose-600 px-3 py-1 text-xs font-bold">
                                        Keluar Grup
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-bento-card>
    </div>

    <!-- Invite & Code Panel -->
    <div class="lg:col-span-5 space-y-4">
        <x-bento-card variant="lime" class="space-y-3">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">Kode Undangan Cepat</span>
            <div class="flex items-center justify-between gap-3">
                <p class="text-2xl font-mono font-extrabold tracking-wider text-[#111214]">{{ $group->invite_code }}</p>
                <button type="button" data-copy-text="{{ $group->invite_code }}" class="rounded-full bg-[#111214] text-white px-4 py-2 text-xs font-bold">
                    Salin Kode
                </button>
            </div>
            @can('manageMembers', $group)
                @if (! $group->isArchived())
                    <form method="POST" action="{{ route('groups.members.regenerate-code', $group) }}">
                        @csrf
                        <button type="submit" class="text-xs font-bold underline text-[#111214]/80 hover:text-[#111214]">
                            Buat Ulang Kode Undangan
                        </button>
                    </form>
                @endif
            @endcan
        </x-bento-card>

        @can('inviteMembers', $group)
            <x-bento-card class="space-y-4">
                <h3 class="text-base font-extrabold text-[#111214]">Undang Anggota via Tautan</h3>
                <form method="POST" action="{{ route('groups.members.invite', $group) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-bold text-[#111214] mb-1">Email Target (Opsional)</label>
                        <input id="email" type="email" name="email" placeholder="Kosongkan untuk tautan bebas" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="invite_role" class="block text-xs font-bold text-[#111214] mb-1">Role</label>
                            <select id="invite_role" name="role" class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm bg-white">
                                <option value="member">Anggota</option>
                                @if ($role === \App\Enums\GroupRole::Owner)
                                    <option value="treasurer">Bendahara</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label for="expires_in_days" class="block text-xs font-bold text-[#111214] mb-1">Berlaku (Hari)</label>
                            <input id="expires_in_days" type="number" name="expires_in_days" value="7" min="1" max="90" class="w-full rounded-2xl border border-neutral-300 px-3 py-2.5 text-sm">
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-full bg-[#111214] text-white py-2.5 text-sm font-bold hover:bg-neutral-800 transition">
                        Buat Tautan Undangan
                    </button>
                </form>

                @if ($invitations->isNotEmpty())
                    <div class="pt-3 border-t border-neutral-100 space-y-2">
                        <p class="text-xs font-bold text-neutral-500">Undangan Menunggu</p>
                        @foreach ($invitations as $inv)
                            <div class="rounded-2xl bg-neutral-50 border border-neutral-200 p-3 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#111214] truncate">{{ $inv->email ?? 'Tautan Umum' }} ({{ $inv->role->label() }})</p>
                                    <p class="text-[11px] text-neutral-500">Exp: {{ $inv->expires_at?->format('d M Y') }}</p>
                                </div>
                                <button type="button" data-copy-text="{{ route('groups.invitations.accept', $inv->token) }}" class="shrink-0 rounded-full bg-white border border-neutral-300 px-3 py-1 font-bold hover:border-[#111214]">
                                    Salin Link
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-bento-card>
        @endcan
    </div>
</div>
@endsection
