@extends('layouts.app')

@section('title', 'Profil - Absensi GenBI Tegal')
@section('page_heading', 'Profil Akun')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">
        <div class="lg:col-span-5 space-y-4">
            <div class="app-card p-4 md:p-5 flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-[#0B3964] text-white flex items-center justify-center font-bold text-base shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-[#0B3964] border border-slate-200">
                        {{ $user->role->label() }}
                        {{ $user->komisariat ? '• ' . $user->komisariat->code : '' }}
                        {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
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
            <form action="{{ route('profile.update') }}" method="POST" class="app-card p-4 md:p-5 space-y-3.5">
                @csrf
                @method('PATCH')

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Data Keanggotaan</h3>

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
