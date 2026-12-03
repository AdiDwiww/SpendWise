@if ($groups->isEmpty())
    <x-empty-state
        title="Tidak ada grup yang cocok"
        description="Coba ubah filter pencarian, buat grup baru, atau gabung menggunakan kode undangan teman Anda."
        :action-url="route('groups.create')"
        action-label="+ Buat Grup Baru"
    />
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($groups as $group)
            @php
                $totalSpent = (float) $group->transactions()->countableExpenses()->sum('amount');
                $budget = $group->budget_amount !== null ? (float) $group->budget_amount : null;
                $percent = ($budget !== null && $budget > 0) ? min(100, round(($totalSpent / $budget) * 100, 1)) : 0;
                $badgeBg = match ($group->type->badgeTone()) {
                    'lime' => 'bg-[#D4F542] text-[#111214]',
                    'obsidian' => 'bg-[#111214] text-white',
                    'amber' => 'bg-amber-400/25 text-amber-900',
                    default => 'bg-orange-400/25 text-orange-900',
                };
            @endphp
            <x-bento-card class="flex flex-col justify-between hover:border-[#111214]/40 transition">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($group->photoUrl())
                                <img src="{{ $group->photoUrl() }}" alt="{{ $group->name }}" class="w-11 h-11 rounded-2xl object-cover border border-neutral-200 shrink-0">
                            @else
                                <div class="w-11 h-11 rounded-2xl bg-[#111214] text-[#D4F542] font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(mb_substr($group->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('groups.show', $group) }}" class="block text-base font-extrabold text-[#111214] hover:underline truncate">
                                    {{ $group->name }}
                                </a>
                                <p class="text-[11px] text-neutral-500 truncate">{{ $group->active_members_count }} anggota · {{ $group->financial_mode->label() }}</p>
                            </div>
                        </div>

                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $badgeBg }}">
                            {{ $group->type->label() }}
                        </span>
                    </div>

                    <div class="mt-4">
                        <p class="text-[11px] font-semibold text-neutral-500">Total Pengeluaran Tercatat</p>
                        <p class="text-xl font-extrabold tabular-nums text-[#111214] mt-0.5">
                            {{ \App\Support\Money::format($totalSpent, $group->currency) }}
                        </p>
                    </div>

                    @if ($budget !== null && $budget > 0)
                        <div class="mt-3">
                            <x-progress-capsule
                                :percent="$percent"
                                :label-left="number_format($percent, 0).'% terpakai'"
                                :label-right="'Target '.\App\Support\Money::formatCompact($budget, $group->currency)"
                            />
                        </div>
                    @endif
                </div>

                <div class="pt-4 mt-5 border-t border-neutral-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <x-avatar-stack :users="$group->users" :limit="3" size="xs" />
                        <span class="text-xs text-neutral-500 font-medium">{{ $group->transactions_count }} transaksi</span>
                    </div>

                    <a href="{{ route('groups.show', $group) }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#111214] hover:bg-[#D4F542] hover:text-[#111214] text-white px-4 py-1.5 text-xs font-bold border border-[#111214] transition">
                        <span>Buka</span>
                        <span>→</span>
                    </a>
                </div>
            </x-bento-card>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $groups->links() }}
    </div>
@endif
