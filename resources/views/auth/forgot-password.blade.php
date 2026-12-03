@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi — SpendWise')

@section('content')
<div class="min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md space-y-6">
        <a href="{{ route('landing') }}" class="inline-block">
            <x-brand-logo />
        </a>

        <div>
            <h1 class="text-2xl font-extrabold text-[#111214]">Reset Kata Sandi</h1>
            <p class="text-sm text-neutral-500 mt-1">Masukkan email akun Anda untuk menerima tautan pengaturan ulang sandi.</p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-lime-100 border border-lime-400 px-4 py-3 text-sm text-[#111214]">
                {{ session('status') }}
            </div>
        @endif

        <x-bento-card>
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-[#111214] mb-1.5">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-full bg-[#111214] text-white py-3 text-sm font-bold hover:bg-neutral-800 transition">
                    Kirim Tautan Reset
                </button>
            </form>
        </x-bento-card>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-neutral-600 hover:text-[#111214]">← Kembali ke halaman masuk</a>
        </p>
    </div>
</div>
@endsection
