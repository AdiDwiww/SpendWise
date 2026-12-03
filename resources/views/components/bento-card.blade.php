@props([
    'variant' => 'white',
    'padding' => 'p-5 sm:p-6',
])

@php
    $variantClasses = match ($variant) {
        'lime' => 'bg-[#D4F542] text-[#111214] border border-[#111214]/20',
        'obsidian' => 'bg-[#111214] text-white border border-neutral-800',
        default => 'bg-white text-[#111214] border border-neutral-200/90',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-3xl {$variantClasses} {$padding}"]) }}>
    {{ $slot }}
</div>
