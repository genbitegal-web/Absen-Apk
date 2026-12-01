@extends('layouts.app')

@section('title', 'Profil - GENDIS')
@section('page_heading', 'Profil Akun')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">
        <div class="lg:col-span-5 space-y-4">
            <div class="app-card p-4 md:p-5 flex items-center gap-3.5">
                <x-user-avatar :user="$user" size="xl" shape="rounded" class="ring-2 ring-[#004B87]/20 shadow-sm" />
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-[#0B3964] border border-slate-200">
                        {{ $user->role->label() }}
                        {{ $user->komisariat ? '• ' . $user->komisariat->code : '' }}
                        {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
                        {{ $user->ministry ? '• ' . $user->ministry->label() : '' }}
                    </span>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <x-button type="submit" variant="danger-soft" size="lg" class="w-full">
                    <x-lucide-log-out class="w-4 h-4" />
                    Keluar dari Akun
                </x-button>
            </form>
        </div>

        <div class="lg:col-span-7 space-y-4 md:space-y-6">
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data"
                  x-data="{ previewUrl: @js($user->avatarUrl()), pickFile(e) { const f = e.target.files[0]; if (f) this.previewUrl = URL.createObjectURL(f); } }"
                  class="app-card p-4 md:p-5 space-y-3.5">
                @csrf
                @method('PATCH')

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Data Keanggotaan &amp; Foto Profil</h3>

                <div class="flex flex-wrap items-center gap-3.5 p-3 rounded-2xl bg-[#F4F8FE] border border-[#004B87]/12">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Preview foto profil"
                             class="w-14 h-14 rounded-2xl object-cover ring-2 ring-[#004B87]/25 shrink-0 bg-[#002B5B]">
                    </template>
                    <template x-if="!previewUrl">
                        <span class="w-14 h-14 rounded-2xl bg-gradient-to-br from-[#005CA8] to-[#00234A] text-white inline-flex items-center justify-center font-display font-bold text-base shrink-0">
                            {{ $user->initials() }}
                        </span>
                    </template>

                    <div class="flex-1 min-w-[180px] space-y-1.5">
                        <label class="block text-xs font-semibold text-[#002B5B]">Foto Profil</label>
                        <input type="file" name="avatar" accept="image/*" @change="pickFile"
                               class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#004B87] file:text-white hover:file:bg-[#003B73] cursor-pointer">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                            <span>JPG / PNG / WEBP, maks. 2 MB</span>
                            @if ($user->avatar_path)
                                <label class="inline-flex items-center gap-1 text-rose-600 font-medium cursor-pointer">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-rose-600">
                                    <span>Hapus foto</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Anggota</label>
                        <input type="text" name="member_code" value="{{ old('member_code', $user->member_code) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                    </div>
                </div>

                <x-button type="submit" variant="primary" size="md" class="w-full sm:w-auto">
                    <x-lucide-check class="w-4 h-4" />
                    Simpan Perubahan
                </x-button>
            </form>

            {{-- Form Ganti Kata Sandi --}}
            <form action="{{ route('profile.password') }}" method="POST"
                  x-data="{ showCurrent: false, showNew: false }"
                  class="app-card p-4 md:p-5 space-y-3.5">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-2">
                    <x-lucide-lock-keyhole class="w-4 h-4 text-[#0B3964]" />
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Ganti Kata Sandi</h3>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input :type="showCurrent ? 'text' : 'password'" name="current_password" required
                               placeholder="Masukkan kata sandi saat ini"
                               class="w-full rounded-xl border border-slate-300 pl-3 pr-10 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                        <button type="button" @click="showCurrent = !showCurrent"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <x-lucide-eye class="w-4 h-4" x-show="!showCurrent" />
                            <x-lucide-eye-off class="w-4 h-4" x-show="showCurrent" x-cloak />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                        <div class="relative">
                            <input :type="showNew ? 'text' : 'password'" name="password" required minlength="8"
                                   placeholder="Minimal 8 karakter"
                                   class="w-full rounded-xl border border-slate-300 pl-3 pr-10 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                            <button type="button" @click="showNew = !showNew"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <x-lucide-eye class="w-4 h-4" x-show="!showNew" />
                                <x-lucide-eye-off class="w-4 h-4" x-show="showNew" x-cloak />
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input :type="showNew ? 'text' : 'password'" name="password_confirmation" required minlength="8"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                    </div>
                </div>

                <x-button type="submit" variant="dark" size="md" class="w-full sm:w-auto">
                    <x-lucide-key-round class="w-4 h-4" />
                    Perbarui Kata Sandi
                </x-button>
            </form>
        </div>
    </div>
@endsection
