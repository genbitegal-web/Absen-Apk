@extends('layouts.guest')

@section('title', 'Masuk - Absensi GenBI Tegal')

@section('content')
    <div class="space-y-5" x-data="{ showPassword: false }">
        <div>
            <h2 class="text-lg font-bold text-[#002B5B]">Masuk ke Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5">Silakan masuk menggunakan email anggota atau pengurus yang terdaftar.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 flex items-center gap-2">
                <x-lucide-alert-circle class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <div class="relative">
                    <x-lucide-mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="nama@domain.com"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white pl-10 pr-3.5 py-2.5 text-sm transition focus:outline-none focus:border-[#004B87] focus:ring-2 focus:ring-[#004B87]/15">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <x-lucide-lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input :type="showPassword ? 'text' : 'password'" name="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white pl-10 pr-10 py-2.5 text-sm transition focus:outline-none focus:border-[#004B87] focus:ring-2 focus:ring-[#004B87]/15">
                    <button type="button" @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <x-lucide-eye class="w-4 h-4" x-show="!showPassword" />
                        <x-lucide-eye-off class="w-4 h-4" x-show="showPassword" x-cloak />
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#004B87]">
                <span>Pertahankan sesi masuk</span>
            </label>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                <x-lucide-log-in class="w-4 h-4" />
                <span>Masuk</span>
            </x-button>
        </form>

        <p class="text-center text-xs text-slate-500 pt-3 border-t border-slate-100">
            Belum memiliki akun anggota?
            <a href="{{ route('register') }}" class="font-semibold text-[#004B87] hover:underline">Daftar Anggota</a>
        </p>
    </div>
@endsection
