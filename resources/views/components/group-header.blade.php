@props([
    'group',
    'active' => 'overview',
    'role' => null,
])

@php
    $settings = $group->settings;
    $tabs = [
        ['key' => 'overview', 'label' => 'Ringkasan', 'route' => route('groups.show', $group), 'show' => true],
        ['key' => 'transactions', 'label' => 'Transaksi', 'route' => route('groups.transactions.index', $group), 'show' => true],
        ['key' => 'splits', 'label' => 'Split Bill', 'route' => route('groups.splits.index', $group), 'show' => ($settings?->enable_split_bill ?? true) || $group->transactions()->where('split_method', '!=', 'none')->exists()],
        ['key' => 'reimbursements', 'label' => 'Reimbursement', 'route' => route('groups.reimbursements.index', $group), 'show' => ($settings?->enable_reimbursement ?? false) || $group->reimbursements()->exists()],
        ['key' => 'cash', 'label' => 'Kas Grup', 'route' => route('groups.cash.index', $group), 'show' => ($settings?->enable_cash_management ?? false) || $group->cashAccounts()->exists()],
        ['key' => 'members', 'label' => 'Anggota', 'route' => route('groups.members.index', $group), 'show' => true],
        ['key' => 'reports', 'label' => 'Laporan', 'route' => route('groups.reports.index', $group), 'show' => true],
    ];
@endphp

<div class="space-y-4 mb-6">
    @if ($group->isArchived())
        <div class="rounded-2xl bg-amber-50 border border-amber-300 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs sm:text-sm font-medium text-amber-900">
                <strong>Grup Diarsipkan:</strong> Riwayat tetap dapat dilihat, namun transaksi baru dinonaktifkan.
            </span>
            @can('archive', $group)
                <form method="POST" action="{{ route('groups.unarchive', $group) }}">
                    @csrf
                    <button type="submit" class="rounded-full bg-[#111214] text-white px-4 py-1.5 text-xs font-bold">
                        Aktifkan Kembali
                    </button>
                </form>
            @endcan
        </div>
    @endif

    <div class="rounded-3xl bg-white border border-neutral-200/90 p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                @if ($group->photoUrl())
                    <img src="{{ $group->photoUrl() }}" alt="{{ $group->name }}" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-neutral-200 shrink-0">
                @else
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#D4F542] border border-[#111214]/15 text-[#111214] flex items-center justify-center font-extrabold text-lg shrink-0">
                        {{ strtoupper(mb_substr($group->name, 0, 2)) }}
                    </div>
                @endif

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#111214] truncate">{{ $group->name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#111214] text-[#D4F542]">
                            {{ $group->type->label() }}@if ($role) · {{ $role->label() }}@endif
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-neutral-500">
                        <button type="button" data-copy-text="{{ $group->invite_code }}" class="font-mono font-bold text-[#111214] hover:underline" title="Klik untuk menyalin kode undangan">
                            Kode: {{ $group->invite_code }} ❐
                        </button>
                        <span>·</span>
                        <span>{{ $group->users->count() }} anggota</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('groups.settings.edit', $group) }}"
                    title="Pengaturan Grup"
                    class="h-10 px-3.5 rounded-full border {{ $active === 'settings' ? 'bg-[#111214] text-white border-[#111214]' : 'bg-white text-neutral-700 border-neutral-200 hover:border-[#111214]' }} inline-flex items-center gap-1.5 text-xs font-bold transition"
                >
                    <span>⚙</span>
                    <span>Pengaturan</span>
                </a>

                @can('create', [\App\Models\Transaction::class, $group])
                    <a href="{{ route('groups.transactions.create', $group) }}" class="inline-flex items-center gap-2 rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 py-2.5 text-xs sm:text-sm font-extrabold transition">
                        <span>+ Catat Transaksi</span>
                    </a>
                @endcan
            </div>
        </div>

        <nav aria-label="Navigasi Internal Grup" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-4 mt-4 border-t border-neutral-100">
            @foreach ($tabs as $tab)
                @if ($tab['show'])
                    <a
                        href="{{ $tab['route'] }}"
                        class="shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition border {{ $active === $tab['key'] ? 'bg-[#111214] text-white border-[#111214]' : 'bg-white text-neutral-700 border-neutral-200 hover:border-neutral-900/40' }}"
                    >
                        {{ $tab['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </div>
</div>
