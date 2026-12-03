@extends('layouts.guest')

@section('title', 'Masuk — SpendWise')

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    <!-- Left Landscape Brand Showcase (Hidden/compact on portrait) -->
    <div class="hidden lg:flex lg:col-span-5 bg-[#111214] text-white p-10 flex-col justify-between">
        <a href="{{ route('landing') }}">
            <x-brand-logo :dark="true" />
        </a>

        <div class="space-y-6">
            <div class="rounded-3xl bg-[#D4F542] text-[#111214] p-6">
                <p class="text-xs font-bold uppercase tracking-wider">Transparansi Keuangan</p>
                <p class="text-2xl font-extrabold mt-2">Satu akun untuk semua grup Anda.</p>
                <p class="text-sm text-[#111214]/80 mt-2">Jadi Bendahara di kepanitiaan, Pemilik di grup liburan, dan Anggota di grup kos secara bersamaan.</p>
            </div>
        </div>

        <p class="text-xs text-neutral-500">© {{ now()->year }} SpendWise Platform</p>
    </div>

    <!-- Form Panel -->
    <div class="lg:col-span-7 flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-md space-y-6">
            <div class="lg:hidden">
                <a href="{{ route('landing') }}">
                    <x-brand-logo />
                </a>
            </div>

            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111214]">Selamat datang kembali</h1>
                <p class="text-sm text-neutral-500 mt-1">Masuk untuk mengelola grup dan transaksi keuangan Anda.</p>
            </div>

            @if (session('status'))
                <div class="rounded-2xl bg-lime-100 border border-lime-400 px-4 py-3 text-sm text-[#111214]">
                    {{ session('status') }}
                </div>
            @endif

            <x-bento-card>
                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold text-[#111214] mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none"
                            placeholder="nama@email.com"
                        >
                        @error('email')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-[#111214]">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-neutral-500 hover:text-[#111214]">Lupa kata sandi?</a>
                        </div>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none"
                            placeholder="••••••••"
                        >
                        @error('password')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs font-medium text-neutral-600 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-neutral-300 text-[#111214] focus:ring-[#D4F542]">
                        <span>Ingat sesi saya</span>
                    </label>

                    <button type="submit" class="w-full rounded-full bg-[#111214] hover:bg-neutral-800 text-white py-3.5 text-sm font-bold transition">
                        Masuk ke SpendWise
                    </button>
                </form>
            </x-bento-card>

            <p class="text-center text-sm text-neutral-600">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-bold text-[#111214] underline decoration-[#D4F542] decoration-2 underline-offset-4">Daftar Sekarang</a>
            </p>
        </div>
    </div>
</div>
@endsection
