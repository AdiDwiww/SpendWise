@extends('layouts.guest')

@section('title', 'SpendWise — Kelola Keuangan Bersama')

@section('content')
<div class="min-h-screen flex flex-col">
    <header class="sticky top-0 z-30 bg-[#F7F8F6]/90 backdrop-blur border-b border-neutral-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}">
                <x-brand-logo />
            </a>
            <div class="flex items-center gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full bg-[#111214] text-white px-5 py-2 text-xs sm:text-sm font-bold hover:bg-neutral-800 transition">
                        Buka Beranda
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full border border-neutral-300 bg-white text-[#111214] px-4 py-2 text-xs sm:text-sm font-semibold hover:border-neutral-900 transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold transition">
                        Daftar Gratis
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-12 lg:py-20 space-y-16">
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-6 space-y-6">
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#111214] leading-[1.12]">
                    Uang bersama jadi rapi, tanpa drama hitung ulang.
                </h1>

                <p class="text-base sm:text-lg text-neutral-600 leading-relaxed max-w-lg">
                    Kelola split bill teman, kas kos, liburan, hingga bendahara kepanitiaan kampus dalam satu tempat yang simpel dan transparan.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-full bg-[#111214] text-white px-7 py-3.5 text-sm font-bold hover:bg-neutral-800 transition">
                            Masuk ke Beranda →
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-7 py-3.5 text-sm font-extrabold transition">
                            Mulai Gratis →
                        </a>
                        <a href="{{ route('login') }}" class="rounded-full bg-white border border-neutral-300 text-[#111214] px-6 py-3.5 text-sm font-semibold hover:border-neutral-900 transition">
                            Sudah Punya Akun
                        </a>
                    @endauth
                </div>
            </div>

            <div class="lg:col-span-6 space-y-4">
                <x-bento-card variant="lime" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#111214] text-[#D4F542] text-[11px] font-bold">
                            Contoh Grup Aktif
                        </span>
                        <p class="text-3xl sm:text-4xl font-extrabold tabular-nums mt-3">Rp 5.250.000</p>
                        <p class="text-xs font-semibold text-[#111214]/75 mt-1">Saldo Kas Kepanitiaan · 6 Anggota</p>
                    </div>
                    <x-radial-gauge :percent="68" title="Anggaran Terpakai" />
                </x-bento-card>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-bento-card variant="obsidian">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#D4F542] text-[#111214] text-[11px] font-bold">Reimbursement</span>
                        <p class="text-2xl font-extrabold tabular-nums mt-3">Rp 480.000</p>
                        <p class="text-xs text-neutral-400 mt-1">Belanja pribadi disetujui bendahara</p>
                    </x-bento-card>

                    <x-bento-card>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/25 text-amber-900 text-[11px] font-bold">Split Bill</span>
                        <p class="text-2xl font-extrabold tabular-nums mt-3">Rp 300.000</p>
                        <div class="mt-3">
                            <x-progress-capsule :percent="67" label-left="2 dari 3 lunas" />
                        </div>
                    </x-bento-card>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-bento-card>
                <span class="inline-flex w-9 h-9 rounded-2xl bg-[#D4F542] border border-[#111214]/15 items-center justify-center font-extrabold text-sm">01</span>
                <h2 class="text-base font-bold mt-4">Split Bill Otomatis</h2>
                <p class="text-sm text-neutral-600 mt-1">Bagi rata, nominal bebas, persentase, atau porsi bagian. Langsung ketahuan siapa berutang ke siapa.</p>
            </x-bento-card>
            <x-bento-card>
                <span class="inline-flex w-9 h-9 rounded-2xl bg-[#111214] text-[#D4F542] items-center justify-center font-extrabold text-sm">02</span>
                <h2 class="text-base font-bold mt-4">Kas & Reimbursement</h2>
                <p class="text-sm text-neutral-600 mt-1">Bendahara bisa verifikasi bukti belanja dulu sebelum kas berkurang dan mengganti dana pribadi anggota.</p>
            </x-bento-card>
            <x-bento-card>
                <span class="inline-flex w-9 h-9 rounded-2xl bg-amber-400 text-[#111214] items-center justify-center font-extrabold text-sm">03</span>
                <h2 class="text-base font-bold mt-4">Laporan Siap Cetak</h2>
                <p class="text-sm text-neutral-600 mt-1">Grafik pengeluaran rapi dan ekspor laporan PDF atau CSV untuk pertanggungjawaban kegiatan.</p>
            </x-bento-card>
        </section>
    </main>

    <footer class="border-t border-neutral-200 bg-white py-6 text-center text-xs text-neutral-500">
        SpendWise · Shared Expense & Financial Management Platform
    </footer>
</div>
@endsection
