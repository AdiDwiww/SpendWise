@extends('layouts.app')

@section('title', 'Notifikasi — SpendWise')
@section('page_title', 'Pusat Notifikasi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#111214]">Notifikasi Aktivitas</h1>
            <p class="text-sm text-neutral-500">Pantau pengajuan pengeluaran, persetujuan, reimbursement, dan anggota baru.</p>
        </div>
        @if ($notifications->isNotEmpty())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="rounded-full bg-[#111214] text-white px-4 py-2 text-xs font-bold hover:bg-neutral-800 transition">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <x-empty-state
            title="Belum ada notifikasi"
            description="Saat ada pengeluaran baru, pengajuan reimbursement, atau anggota baru bergabung di grup Anda, pemberitahuan akan muncul di sini."
            :action-url="route('groups.index')"
            action-label="Lihat Grup Saya"
        />
    @else
        <x-bento-card padding="p-0 overflow-hidden">
            <div class="divide-y divide-neutral-100">
                @foreach ($notifications as $notification)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $notification->read_at ? 'bg-white' : 'bg-[#D4F542]/12' }}">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                @if (! $notification->read_at)
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#111214]"></span>
                                @endif
                                <h3 class="text-sm font-bold text-[#111214]">{{ $notification->data['title'] ?? 'Notifikasi' }}</h3>
                                @if (! empty($notification->data['group_name']))
                                    <span class="px-2 py-0.5 rounded-full bg-neutral-100 text-[11px] font-semibold text-neutral-600">{{ $notification->data['group_name'] }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-neutral-600">{{ $notification->data['body'] ?? '' }}</p>
                            <p class="text-xs text-neutral-400">{{ $notification->created_at?->diffForHumans() }}</p>
                        </div>

                        <div class="shrink-0">
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="rounded-full border border-neutral-300 bg-white hover:border-[#111214] px-4 py-1.5 text-xs font-bold text-[#111214] transition">
                                    {{ $notification->read_at ? 'Buka Detail →' : 'Tandai Dibaca & Buka →' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-bento-card>

        <div>
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
