@props([
    'title',
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-neutral-300 bg-white p-8 sm:p-10 text-center']) }}>
    <div class="w-12 h-12 rounded-2xl bg-[#D4F542] border border-[#111214]/15 text-[#111214] mx-auto flex items-center justify-center mb-4">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
        </svg>
    </div>
    <h3 class="text-base font-bold text-[#111214]">{{ $title }}</h3>
    @if ($description)
        <p class="text-sm text-neutral-500 mt-1 max-w-md mx-auto">{{ $description }}</p>
    @endif
    @if ($actionUrl && $actionLabel)
        <div class="mt-5">
            <a href="{{ $actionUrl }}" class="inline-flex items-center gap-2 rounded-full bg-[#111214] text-white px-5 py-2.5 text-sm font-semibold hover:bg-neutral-800 transition">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
