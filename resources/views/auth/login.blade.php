@extends('layouts.guest')

@section('title', 'Masuk - Absensi GenBI Tegal')

@section('content')
    <div class="space-y-5">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Masuk ke Akun</h2>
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
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="nama@domain.com"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964] focus:ring-2 focus:ring-[#0B3964]/15">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                <input type="password" name="password" required
                       placeholder="Masukkan kata sandi"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964] focus:ring-2 focus:ring-[#0B3964]/15">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0B3964]">
                <span>Pertahankan sesi masuk</span>
            </label>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                <x-lucide-log-in class="w-4 h-4" />
                <span>Masuk</span>
            </x-button>
        </form>

        <p class="text-center text-xs text-slate-500 pt-2 border-t border-slate-100">
            Belum memiliki akun anggota?
            <a href="{{ route('register') }}" class="font-semibold text-[#0B3964] hover:underline">Daftar Anggota</a>
        </p>
    </div>
@endsection
