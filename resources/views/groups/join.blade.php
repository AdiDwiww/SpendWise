@extends('layouts.app')

@section('title', 'Gabung Grup — SpendWise')
@section('page_title', 'Gabung Grup via Kode Undangan')

@section('content')
<div class="max-w-lg mx-auto py-4">
    <x-bento-card class="space-y-5">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-[#D4F542] text-[#111214] text-xs font-bold">Kode Undangan</span>
            <h1 class="text-2xl font-extrabold text-[#111214] mt-3">Bergabung ke Grup Teman</h1>
            <p class="text-sm text-neutral-500 mt-1">Masukkan kode undangan grup (contoh: <span class="font-mono font-bold text-[#111214]">SW-A1B2C3</span>) yang dibagikan oleh pemilik grup.</p>
        </div>

        <form method="POST" action="{{ route('groups.join.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="invite_code" class="block text-xs font-bold text-[#111214] mb-1.5">Kode Undangan Grup</label>
                <input
                    id="invite_code"
                    type="text"
                    name="invite_code"
                    value="{{ old('invite_code', $prefillCode) }}"
                    required
                    autofocus
                    placeholder="SW-XXXXXX"
                    class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-base font-mono uppercase tracking-wider focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none"
                >
                @error('invite_code')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-full bg-[#111214] hover:bg-neutral-800 text-white py-3.5 text-sm font-bold transition">
                Gabung ke Grup →
            </button>
        </form>
    </x-bento-card>
</div>
@endsection
