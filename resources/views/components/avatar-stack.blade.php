@props([
    'users',
    'limit' => 4,
    'size' => 'sm',
])

@php
    $collection = collect($users);
    $visible = $collection->take($limit);
    $remaining = max(0, $collection->count() - $limit);
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center -space-x-2']) }}>
    @foreach ($visible as $member)
        <x-avatar :user="$member" :size="$size" />
    @endforeach
    @if ($remaining > 0)
        <span class="w-8 h-8 rounded-full bg-[#111214] text-white text-[11px] font-bold inline-flex items-center justify-center border-2 border-white">
            +{{ $remaining }}
        </span>
    @endif
</div>
