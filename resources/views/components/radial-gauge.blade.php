@props([
    'percent' => 65,
    'title' => 'Rasio Penggunaan',
])

@php
    $clamped = max(0, min(100, (float) $percent));
    $radius = 74;
    $circumference = M_PI * $radius;
    $dashOffset = $circumference - ($circumference * ($clamped / 100));
@endphp

<div {{ $attributes->merge(['class' => 'relative flex flex-col items-center justify-end pt-2 select-none']) }}>
    <svg viewBox="0 0 200 112" class="w-48 sm:w-52 overflow-visible" aria-hidden="true">
        <!-- Base Obsidian Semi-Circle Track -->
        <path
            d="M 26 100 A 74 74 0 0 1 174 100"
            fill="none"
            stroke="#111214"
            stroke-width="26"
            stroke-linecap="round"
        />
        <!-- Subtle Dashed Ticks inside Track -->
        <path
            d="M 26 100 A 74 74 0 0 1 174 100"
            fill="none"
            stroke="rgba(255,255,255,0.22)"
            stroke-width="2"
            stroke-dasharray="2 11"
        />
        <!-- Active Volt Lime Progress Arc -->
        <path
            d="M 26 100 A 74 74 0 0 1 174 100"
            fill="none"
            stroke="#FFFFFF"
            stroke-opacity="0.9"
            stroke-width="5"
            stroke-linecap="round"
            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
            stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"
        />
        <text x="16" y="106" font-size="9" font-weight="700" fill="#111214">0%</text>
        <text x="93" y="14" font-size="9" font-weight="700" fill="#111214">50%</text>
        <text x="171" y="106" font-size="9" font-weight="700" fill="#111214">100%</text>
    </svg>
    <div class="-mt-11 inline-flex items-center gap-1.5 rounded-full bg-[#111214] text-white px-3.5 py-2 border-2 border-white shadow-sm">
        <span class="w-4 h-4 rounded-full border-2 border-white"></span>
        <span class="text-xs font-extrabold tabular-nums">{{ number_format($clamped, 0) }}%</span>
        <span class="w-5 h-5 rounded-full bg-[#D4F542] text-[#111214] inline-flex items-center justify-center">
            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </span>
    </div>
    <p class="text-[11px] font-semibold text-[#111214]/75 mt-1.5">{{ $title }}</p>
</div>
