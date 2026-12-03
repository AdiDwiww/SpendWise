@extends('layouts.guest')

@section('title', 'Daftar Akun — SpendWise')

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    <div class="hidden lg:flex lg:col-span-5 bg-[#111214] text-white p-10 flex-col justify-between">
        <a href="{{ route('landing') }}">
            <x-brand-logo :dark="true" />
        </a>

        <div class="space-y-4">
            <div class="rounded-3xl bg-[#D4F542] text-[#111214] p-6">
                <p class="text-xs font-bold uppercase tracking-wider">Mulai Dalam 1 Menit</p>
                <p class="text-2xl font-extrabold mt-2">Buat ruang keuangan pertama Anda secara gratis.</p>
                <p class="text-sm text-[#111214]/80 mt-2">Split bill restoran, liburan teman, hingga LPJ kepanitiaan kampus tersusun rapi otomatis.</p>
            </div>
        </div>

        <p class="text-xs text-neutral-500">© {{ now()->year }} SpendWise Platform</p>
    </div>

    <div class="lg:col-span-7 flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-md space-y-6">
            <div class="lg:hidden">
                <a href="{{ route('landing') }}">
                    <x-brand-logo />
                </a>
            </div>

            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111214]">Buat Akun Baru</h1>
                <p class="text-sm text-neutral-500 mt-1">Gabung dengan teman atau kelola keuangan tim Anda.</p>
            </div>

            <x-bento-card>
                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-bold text-[#111214] mb-1.5">Nama Lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none" placeholder="Adi Pratama">
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-bold text-[#111214] mb-1.5">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none" placeholder="adi@kampus.ac.id">
                        @error('email')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-bold text-[#111214] mb-1.5">No. WhatsApp / HP (Opsional)</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none" placeholder="081234567890">
                        @error('phone')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="password" class="block text-xs font-bold text-[#111214] mb-1.5">Kata Sandi</label>
                            <input id="password" type="password" name="password" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none" placeholder="Min. 8 karakter">
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-[#111214] mb-1.5">Konfirmasi Sandi</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required class="w-full rounded-2xl border border-neutral-300 px-4 py-3 text-sm focus:border-[#111214] focus:ring-2 focus:ring-[#D4F542] outline-none" placeholder="Ulangi sandi">
                        </div>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="w-full rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 py-3.5 text-sm font-extrabold transition">
                        Daftar Sekarang
                    </button>
                </form>
            </x-bento-card>

            <p class="text-center text-sm text-neutral-600">
                Sudah terdaftar?
                <a href="{{ route('login') }}" class="font-bold text-[#111214] underline decoration-[#D4F542] decoration-2 underline-offset-4">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
