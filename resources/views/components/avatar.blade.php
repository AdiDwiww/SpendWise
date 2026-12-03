@props([
    'user',
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-7 h-7 text-[10px]',
        'sm' => 'w-8 h-8 text-xs',
        'lg' => 'w-12 h-12 text-sm',
        'xl' => 'w-16 h-16 text-lg',
        default => 'w-10 h-10 text-xs',
    };
    $avatarUrl = $user?->avatarUrl();
@endphp

@if ($avatarUrl)
    <img
        src="{{ $avatarUrl }}"
        alt="{{ $user->name }}"
        {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full object-cover border-2 border-white bg-neutral-100 shrink-0"]) }}
    >
@else
    <span {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full bg-[#111214] text-[#D4F542] font-bold inline-flex items-center justify-center border-2 border-white shrink-0 select-none"]) }}>
        {{ $user?->initials() ?? 'SW' }}
    </span>
@endif
