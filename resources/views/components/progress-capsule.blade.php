@props([
    'percent' => 0,
    'labelLeft' => null,
    'labelRight' => null,
])

@php
    $clamped = max(0, min(100, (float) $percent));
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($labelLeft || $labelRight)
        <div class="flex items-center justify-between text-xs gap-2">
            <span class="font-semibold text-[#111214] tabular-nums">{{ $labelLeft }}</span>
            <span class="text-neutral-500 tabular-nums">{{ $labelRight }}</span>
        </div>
    @endif
    <div class="h-6 rounded-full border border-[#111214]/80 bg-white p-1 spendwise-capsule-track overflow-hidden flex items-center">
        <div
            class="h-full rounded-full bg-[#D4F542] border border-[#111214]/40 transition-all duration-500 flex items-center justify-end pr-1"
            style="width: {{ max($clamped > 0 ? 12 : 0, $clamped) }}%;"
        >
            @if ($clamped >= 18)
                <span class="w-2 h-2 rounded-full bg-[#111214]"></span>
            @endif
        </div>
    </div>
</div>
