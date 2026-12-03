@if ($transactions->isEmpty())
    <x-empty-state
        title="Belum ada transaksi ditemukan"
        description="Coba ubah kata kunci pencarian atau catat transaksi baru untuk grup ini."
        :action-url="$group->isArchived() ? null : route('groups.transactions.create', $group)"
        action-label="+ Catat Transaksi"
    />
@else
    <x-bento-card padding="p-0 overflow-hidden">
        <!-- Landscape Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-neutral-100 text-[11px] uppercase tracking-wider text-neutral-400">
                        <th class="py-3.5 px-5">Tanggal</th>
                        <th class="py-3.5 px-4">Transaksi</th>
                        <th class="py-3.5 px-4">Oleh / Sumber</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach ($transactions as $txn)
                        <tr class="hover:bg-neutral-50/70 transition">
                            <td class="py-3.5 px-5 whitespace-nowrap text-xs font-semibold text-neutral-600">
                                {{ $txn->transaction_date->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('groups.transactions.show', [$group, $txn]) }}" class="font-bold text-[#111214] hover:underline">
                                    {{ $txn->title }}
                                </a>
                                <p class="text-xs text-neutral-500">
                                    {{ $txn->type->label() }}
                                    @if ($txn->category) · {{ $txn->category->name }} @endif
                                    @if ($txn->splits_count > 0) · Split Bill @endif
                                    @if ($txn->reimbursement) · Reimburse @endif
                                </p>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-neutral-600">
                                <p class="font-semibold text-[#111214]">{{ $txn->payer?->name ?? $txn->creator->name }}</p>
                                <p class="text-[11px] text-neutral-400">{{ $txn->funding_source->label() }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <x-status-pill :status="$txn->status" />
                            </td>
                            <td class="py-3.5 px-5 text-right font-extrabold tabular-nums whitespace-nowrap {{ $txn->type->isCashInflow() ? 'text-emerald-600' : 'text-[#111214]' }}">
                                <a href="{{ route('groups.transactions.show', [$group, $txn]) }}" class="hover:underline">
                                    {{ $txn->type->isCashInflow() ? '+' : '' }}{{ \App\Support\Money::format($txn->amount, $group->currency) }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Portrait Mobile List Cards -->
        <div class="md:hidden divide-y divide-neutral-100">
            @foreach ($transactions as $txn)
                <a href="{{ route('groups.transactions.show', [$group, $txn]) }}" class="block p-4 space-y-1.5 hover:bg-neutral-50">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#111214] truncate">{{ $txn->title }}</p>
                            <p class="text-[11px] text-neutral-500">{{ $txn->transaction_date->format('d M Y') }} · {{ $txn->type->label() }}</p>
                        </div>
                        <span class="text-sm font-extrabold tabular-nums shrink-0 {{ $txn->type->isCashInflow() ? 'text-emerald-600' : 'text-[#111214]' }}">
                            {{ \App\Support\Money::format($txn->amount, $group->currency) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <x-status-pill :status="$txn->status" />
                        <span class="text-[11px] text-neutral-400">{{ $txn->payer?->name ?? $txn->creator->name }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </x-bento-card>

    <div class="mt-4">
        {{ $transactions->links() }}
    </div>
@endif
