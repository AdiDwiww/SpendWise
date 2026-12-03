@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi — SpendWise')

@section('content')
<div class="min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md space-y-6">
        <a href="{{ route('landing') }}" class="inline-block">
            <x-brand-logo />
        </a>

        <h1 class="text-2xl font-extrabold text-[#111214]">Buat Kata Sandi Baru</h1>

        <x-bento-card>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-xs font-bold text-[#111214] mb-1.5">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-[#111214] mb-1.5">Kata Sandi Baru</label>
                    <input id="password" type="password" name="password" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm">
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-[#111214] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm">
                </div>

                <button type="submit" class="w-full rounded-full bg-[#111214] text-white py-3 text-sm font-bold hover:bg-neutral-800 transition">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </x-bento-card>
    </div>
</div>
@endsection
