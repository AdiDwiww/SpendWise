<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SpendWise')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F8F6] text-[#111214] antialiased">
    @php
        $authUser = auth()->user();
        $sidebarGroups = $authUser
            ? $authUser->groups()->orderByDesc('updated_at')->limit(4)->get()
            : collect();
        $unreadNotifCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    @endphp

    <div
        class="hidden"
        data-flash-messages
        data-success="{{ session('success') }}"
        data-error="{{ session('error') }}"
    ></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Landscape / Desktop Fixed Sidebar -->
        <aside class="hidden lg:flex lg:flex-col lg:w-64 xl:w-72 shrink-0 bg-white border-r border-neutral-200/80 sticky top-0 h-screen">
            <div class="p-6 flex items-center justify-between border-b border-neutral-100">
                <a href="{{ route('dashboard') }}" class="focus:outline-none">
                    <x-brand-logo />
                </a>
            </div>

            <div class="flex-1 overflow-y-auto px-4 py-5 space-y-6">
                <div class="space-y-1.5">
                    <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-neutral-400">Menu Utama</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-[#111214] text-white' : 'text-neutral-700 hover:bg-neutral-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('groups.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl text-sm font-semibold transition {{ request()->routeIs('groups.index', 'groups.show', 'groups.transactions.*', 'groups.splits.*', 'groups.reimbursements.*', 'groups.cash.*', 'groups.members.*', 'groups.reports.*', 'groups.settings.*') ? 'bg-[#111214] text-white' : 'text-neutral-700 hover:bg-neutral-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Grup Saya</span>
                    </a>

                    <a href="{{ route('groups.join.create') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl text-sm font-semibold transition {{ request()->routeIs('groups.join.*') ? 'bg-[#111214] text-white' : 'text-neutral-700 hover:bg-neutral-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Gabung Kode</span>
                    </a>

                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-2xl text-sm font-semibold transition {{ request()->routeIs('notifications.*') ? 'bg-[#111214] text-white' : 'text-neutral-700 hover:bg-neutral-100' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span>Notifikasi</span>
                        </span>
                        @if ($unreadNotifCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#D4F542] text-[#111214]">
                                {{ $unreadNotifCount }}
                            </span>
                        @endif
                    </a>
                </div>

                @if ($sidebarGroups->isNotEmpty())
                    <div class="space-y-2">
                        <div class="px-3 flex items-center justify-between">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Grup Terakhir</p>
                            <a href="{{ route('groups.index') }}" class="text-[11px] font-semibold text-neutral-500 hover:text-[#111214]">Semua</a>
                        </div>
                        <div class="space-y-1">
                            @foreach ($sidebarGroups as $navGroup)
                                <a href="{{ route('groups.show', $navGroup) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-2xl text-xs font-semibold text-neutral-700 hover:bg-neutral-100 transition truncate">
                                    <span class="w-2 h-2 rounded-full {{ $navGroup->isArchived() ? 'bg-neutral-400' : 'bg-[#D4F542] border border-[#111214]/40' }} shrink-0"></span>
                                    <span class="truncate">{{ $navGroup->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="pt-2">
                    <a href="{{ route('groups.create') }}" class="flex items-center justify-center gap-2 w-full rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-4 py-3 text-sm font-bold transition">
                        <span>+ Buat Grup Baru</span>
                    </a>
                </div>
            </div>

            <div class="p-4 border-t border-neutral-100 flex items-center justify-between gap-2">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0">
                    <x-avatar :user="$authUser" size="sm" />
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#111214] truncate">{{ $authUser->name }}</p>
                        <p class="text-[11px] text-neutral-500 truncate">{{ $authUser->email }}</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="p-2 rounded-full hover:bg-neutral-100 text-neutral-600 hover:text-rose-600 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile / Portrait Slide-over Drawer -->
        <div data-mobile-drawer class="fixed inset-0 z-50 hidden lg:hidden">
            <div data-drawer-close class="fixed inset-0 bg-[#111214]/50 backdrop-blur-xs"></div>
            <div class="relative w-72 max-w-[85vw] bg-white h-full p-5 flex flex-col justify-between shadow-2xl">
                <div class="space-y-6 overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <x-brand-logo />
                        <button type="button" data-drawer-close class="w-9 h-9 rounded-full border border-neutral-200 flex items-center justify-center text-neutral-600">
                            ✕
                        </button>
                    </div>
                    <nav class="space-y-1.5">
                        <a href="{{ route('dashboard') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Dashboard</a>
                        <a href="{{ route('groups.index') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('groups.index') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Grup Saya</a>
                        <a href="{{ route('groups.create') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('groups.create') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Buat Grup</a>
                        <a href="{{ route('groups.join.create') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('groups.join.*') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Gabung Kode</a>
                        <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('notifications.*') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Notifikasi ({{ $unreadNotifCount }})</a>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 rounded-2xl text-sm font-semibold {{ request()->routeIs('profile.*') ? 'bg-[#111214] text-white' : 'text-neutral-700' }}">Profil</a>
                    </nav>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-neutral-100">
                    @csrf
                    <button type="submit" class="w-full rounded-full border border-neutral-300 py-2.5 text-sm font-semibold text-rose-600">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Workspace Content -->
        <div class="flex-1 min-w-0 flex flex-col">
            <!-- Top Header Bar -->
            <header class="sticky top-0 z-30 bg-[#F7F8F6]/90 backdrop-blur border-b border-neutral-200/70">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" data-drawer-open class="lg:hidden w-10 h-10 rounded-full bg-white border border-neutral-200 flex items-center justify-center text-[#111214]" aria-label="Buka menu">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold text-[#111214] truncate">@yield('page_title', 'SpendWise')</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <a href="{{ route('groups.create') }}" title="Buat Grup Baru" class="w-10 h-10 rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 inline-flex items-center justify-center font-bold text-lg transition sm:w-auto sm:px-4 sm:text-xs sm:gap-1.5">
                            <span>+</span>
                            <span class="hidden sm:inline">Grup Baru</span>
                        </a>

                        <!-- Notification Bell Dropdown -->
                        <div class="relative">
                            <button
                                type="button"
                                data-notif-trigger
                                data-url="{{ route('notifications.recent') }}"
                                class="relative w-10 h-10 rounded-full bg-white border border-neutral-200 hover:border-neutral-900/40 flex items-center justify-center text-[#111214] transition"
                                aria-label="Notifikasi"
                            >
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                <span data-notif-badge class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-[#D4F542] border border-[#111214] text-[#111214] text-[10px] font-extrabold flex items-center justify-center">
                                    {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                                </span>
                            </button>

                            <div data-notif-dropdown class="hidden absolute right-0 mt-2 w-80 max-w-[90vw] rounded-3xl bg-white border border-neutral-200 shadow-xl overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-neutral-100 flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#111214]">Notifikasi Terbaru</span>
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-neutral-500 hover:text-[#111214]">Lihat semua</a>
                                </div>
                                <div data-notif-list class="max-h-72 overflow-y-auto divide-y divide-neutral-100">
                                    <div class="px-4 py-6 text-center text-xs text-neutral-400">Memuat notifikasi...</div>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="hidden sm:inline-flex items-center gap-2 rounded-full bg-white border border-neutral-200 pl-1 pr-3 py-1 hover:border-neutral-900/40 transition">
                            <x-avatar :user="$authUser" size="sm" />
                            <span class="text-xs font-semibold text-[#111214] max-w-28 truncate">{{ $authUser->name }}</span>
                        </a>
                    </div>
                </div>
            </header>

            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 lg:pb-10">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Portrait / Mobile Fixed Bottom Navigation -->
    <nav aria-label="Navigasi Mobile" class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-neutral-200 px-3 py-2 flex items-center justify-around">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('dashboard') ? 'text-[#111214]' : 'text-neutral-400' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Beranda</span>
        </a>
        <a href="{{ route('groups.index') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('groups.*') && !request()->routeIs('groups.create') ? 'text-[#111214]' : 'text-neutral-400' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Grup</span>
        </a>
        <a href="{{ route('groups.create') }}" class="-mt-5 w-12 h-12 rounded-full bg-[#D4F542] text-[#111214] border-2 border-[#111214] flex items-center justify-center shadow-md font-extrabold text-xl" aria-label="Buat Grup">
            +
        </a>
        <a href="{{ route('notifications.index') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('notifications.*') ? 'text-[#111214]' : 'text-neutral-400' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <span>Notif</span>
        </a>
        <a href="{{ route('profile.edit') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('profile.*') ? 'text-[#111214]' : 'text-neutral-400' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Profil</span>
        </a>
    </nav>
</body>
</html>
