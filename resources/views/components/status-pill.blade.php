@props(['status'])

@php
    $label = is_object($status) && method_exists($status, 'label') ? $status->label() : ucfirst((string) $status);
    $classes = is_object($status) && method_exists($status, 'badgeClasses')
        ? $status->badgeClasses()
        : 'bg-neutral-100 text-neutral-800 border-neutral-300';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {$classes}"]) }}>
    {{ $label }}
</span>
