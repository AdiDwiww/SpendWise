@props(['dark' => false])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="relative inline-flex items-center justify-center w-10 h-10 rounded-full {{ $dark ? 'bg-[#D4F542] text-[#111214]' : 'bg-[#111214] text-white' }} border border-black/10 shrink-0">
        <span class="inline-flex items-center -space-x-1.5">
            <span class="w-3.5 h-3.5 rounded-full border-2 {{ $dark ? 'border-[#111214]' : 'border-white' }}"></span>
            <span class="w-4 h-4 rounded-full {{ $dark ? 'bg-[#111214] text-[#D4F542]' : 'bg-[#D4F542] text-[#111214]' }} flex items-center justify-center">
                <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                </svg>
            </span>
        </span>
    </span>
    <div class="leading-none">
        <span class="text-lg font-extrabold tracking-tight {{ $dark ? 'text-white' : 'text-[#111214]' }}">Spend<span class="{{ $dark ? 'text-[#D4F542]' : 'text-neutral-500' }}">Wise</span></span>
    </div>
</div>
