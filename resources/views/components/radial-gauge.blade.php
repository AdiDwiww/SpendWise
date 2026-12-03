@props([
    'percent' => 65,
    'title' => 'Rasio Penggunaan',
])

@php
    $clamped = max(0, min(100, (float) $percent));
    $radius = 68;
    $circumference = M_PI * $radius;
    $dashOffset = $circumference - ($circumference * ($clamped / 100));
@endphp

<div {{ $attributes->merge(['class' => 'relative flex flex-col items-center justify-end pt-1 select-none']) }}>
    <svg viewBox="0 0 234 122" class="w-44 sm:w-48" aria-hidden="true">
        <!-- Base Obsidian Semi-Circle Track -->
        <path
            d="M 49 98 A 68 68 0 0 1 185 98"
            fill="none"
            stroke="#111214"
            stroke-width="22"
            stroke-linecap="round"
        />
        <!-- Subtle Dashed Ticks inside Track -->
        <path
            d="M 49 98 A 68 68 0 0 1 185 98"
            fill="none"
            stroke="rgba(255,255,255,0.22)"
            stroke-width="2"
            stroke-dasharray="2 10"
        />
        <!-- Active Progress Arc -->
        <path
            d="M 49 98 A 68 68 0 0 1 185 98"
            fill="none"
            stroke="#FFFFFF"
            stroke-opacity="0.92"
            stroke-width="5"
            stroke-linecap="round"
            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
            stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"
        />
        <text x="32" y="101" text-anchor="end" font-size="10" font-weight="800" fill="#111214">0%</text>
        <text x="117" y="12" text-anchor="middle" font-size="10" font-weight="800" fill="#111214">50%</text>
        <text x="202" y="101" text-anchor="start" font-size="10" font-weight="800" fill="#111214">100%</text>
    </svg>
    <div class="-mt-8 inline-flex items-center gap-1 rounded-full bg-[#111214] text-white px-2.5 py-1.5 border-2 border-white shadow-sm">
        <span class="w-3.5 h-3.5 rounded-full border-2 border-white"></span>
        <span class="text-[11px] font-extrabold tabular-nums">{{ number_format($clamped, 0) }}%</span>
        <span class="w-4 h-4 rounded-full bg-[#D4F542] text-[#111214] inline-flex items-center justify-center">
            <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </span>
    </div>
    <p class="text-[11px] font-semibold text-[#111214]/75 mt-1.5">{{ $title }}</p>
</div>
