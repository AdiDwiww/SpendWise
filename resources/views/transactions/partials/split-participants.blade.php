@props([
    'members',
    'splitMethods',
    'defaultSplit' => 'equal',
    'hideNone' => false,
    'title' => 'Bagi Tagihan (Split Bill)',
    'subtitle' => 'Pilih metode bagi dan anggota yang ikut menanggung biaya ini.',
])

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-extrabold text-[#111214]">{{ $title }}</h2>
            <p class="text-xs text-neutral-500">{{ $subtitle }}</p>
        </div>
        <select name="split_method" aria-label="Metode Split Bill" class="rounded-full border border-neutral-300 px-4 py-2 text-xs font-bold bg-white">
            @foreach ($splitMethods as $sm)
                @if ($hideNone && $sm === \App\Enums\SplitMethod::None)
                    @continue
                @endif
                <option value="{{ $sm->value }}" @selected($defaultSplit === $sm->value)>{{ $sm->label() }}</option>
            @endforeach
        </select>
    </div>

    <div data-split-participants-box class="hidden space-y-3">
        <div data-split-summary-banner class="rounded-2xl px-4 py-2.5 text-xs font-bold bg-lime-100 text-neutral-900">
            Masukkan nominal tagihan untuk melihat pratinjau pembagian.
        </div>

        <div class="divide-y divide-neutral-100 border border-neutral-200 rounded-2xl overflow-hidden">
            @foreach ($members as $m)
                <div data-split-row class="p-3 sm:px-4 flex flex-wrap items-center justify-between gap-3 bg-white">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="hidden" name="split_participants[{{ $m->id }}][user_id]" value="{{ $m->id }}">
                        <input type="checkbox" name="split_participants[{{ $m->id }}][selected]" value="1" checked data-split-check class="w-4 h-4 accent-[#111214]">
                        <x-avatar :user="$m" size="xs" />
                        <span class="text-sm font-semibold text-[#111214]">{{ $m->name }}</span>
                    </label>

                    <div class="flex items-center gap-2 ml-auto">
                        <div class="flex items-center gap-1.5">
                            <span data-split-unit class="text-xs font-semibold text-neutral-500 hidden">Rp</span>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="split_participants[{{ $m->id }}][value]"
                                value="{{ old("split_participants.{$m->id}.value") }}"
                                data-split-value
                                placeholder="0"
                                class="hidden w-28 rounded-xl border border-neutral-300 px-2.5 py-1.5 text-xs font-bold text-right tabular-nums"
                            >
                        </div>
                        <span data-split-preview class="min-w-24 text-right text-xs font-extrabold tabular-nums text-[#111214] bg-neutral-100 px-2.5 py-1 rounded-full">
                            Rp 0
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
