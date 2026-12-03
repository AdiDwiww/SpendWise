@extends('layouts.app')

@section('title', 'Profil Saya — SpendWise')
@section('page_title', 'Profil & Keamanan Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7">
        <x-bento-card>
            <h2 class="text-lg font-extrabold text-[#111214]">Informasi Profil</h2>
            <p class="text-xs text-neutral-500 mt-0.5">Perbarui identitas Anda yang terlihat oleh anggota grup lain.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 space-y-1">
                    <p class="font-bold">Gagal menyimpan perubahan:</p>
                    @foreach ($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5" id="profile-update-form">
                @csrf
                @method('PUT')

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-3 border-b border-neutral-100" data-image-upload-widget>
                    <input type="hidden" name="remove_avatar" data-image-remove-input value="0">

                    <div class="relative shrink-0">
                        <img
                            src="{{ $user->avatarUrl() ?? '' }}"
                            alt="{{ $user->name }}"
                            data-image-preview
                            data-original-src="{{ $user->avatarUrl() ?? '' }}"
                            class="w-16 h-16 rounded-full object-cover border-2 border-[#111214]/15 bg-neutral-100 {{ $user->avatarUrl() ? '' : 'hidden' }}"
                        >
                        <span
                            data-image-fallback
                            class="w-16 h-16 rounded-full bg-[#111214] text-[#D4F542] font-bold text-lg inline-flex items-center justify-center border-2 border-white select-none {{ $user->avatarUrl() ? 'hidden' : '' }}"
                        >
                            {{ $user->initials() }}
                        </span>
                    </div>

                    <div class="space-y-2 min-w-0 flex-1">
                        <label for="avatar" class="block text-xs font-bold text-[#111214]">Foto Profil</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                id="avatar"
                                type="file"
                                name="avatar"
                                accept="image/*"
                                data-image-input
                                class="text-xs text-neutral-600 file:mr-3 file:rounded-full file:border-0 file:bg-[#D4F542] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-[#111214] hover:file:bg-[#C6EC27]"
                            >

                            <button
                                type="button"
                                data-image-cancel
                                class="hidden rounded-full border border-neutral-300 bg-white px-3 py-1 text-xs font-semibold text-neutral-700 hover:border-[#111214]"
                            >
                                Batal Ganti
                            </button>

                            @if ($user->avatar_path)
                                <button
                                    type="button"
                                    data-image-remove
                                    class="rounded-full border border-rose-300 bg-white px-3 py-1 text-xs font-bold text-rose-600 hover:bg-rose-50 transition"
                                >
                                    Hapus Foto
                                </button>
                            @endif
                        </div>

                        <p data-image-hint class="hidden text-[11px] font-semibold text-amber-700"></p>
                        @error('avatar')
                            <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-bold text-[#111214] mb-1.5">Nama Lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm focus:border-[#111214] outline-none">
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-bold text-[#111214] mb-1.5">No. HP / WhatsApp</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm focus:border-[#111214] outline-none">
                        @error('phone')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-[#111214] mb-1.5">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm focus:border-[#111214] outline-none">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button type="submit" id="profile-save-btn" class="rounded-full bg-[#111214] hover:bg-neutral-800 text-white px-6 py-2.5 text-sm font-bold transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-bento-card>
    </div>

    <div class="lg:col-span-5">
        <x-bento-card>
            <h2 class="text-lg font-extrabold text-[#111214]">Ubah Kata Sandi</h2>
            <p class="text-xs text-neutral-500 mt-0.5">Gunakan minimal 8 karakter yang kuat.</p>

            <form method="POST" action="{{ route('profile.password') }}" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-bold text-[#111214] mb-1.5">Kata Sandi Saat Ini</label>
                    <input id="current_password" type="password" name="current_password" required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                    @error('current_password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-bold text-[#111214] mb-1.5">Kata Sandi Baru</label>
                    <input id="new_password" type="password" name="password" required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-xs font-bold text-[#111214] mb-1.5">Konfirmasi Sandi Baru</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" required class="w-full rounded-2xl border border-neutral-300 px-4 py-2.5 text-sm">
                </div>

                <button type="submit" class="rounded-full bg-[#D4F542] hover:bg-[#C6EC27] text-[#111214] border border-[#111214]/20 px-6 py-2.5 text-sm font-bold transition">
                    Perbarui Kata Sandi
                </button>
            </form>
        </x-bento-card>
    </div>
</div>

@endsection
