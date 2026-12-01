@extends('layouts.guest')

@section('title', 'Daftar Anggota - GENDIS')

@section('content')
    <div class="space-y-4">
        <div>
            <h2 class="text-lg font-bold text-[#002B5B]">Registrasi Anggota</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pilih komisariat perguruan tinggi Anda di wilayah kerja BI Tegal.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Komisariat</label>
                    <select name="komisariat_id" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                        <option value="">-- Pilih Komisariat --</option>
                        @foreach ($komisariats as $kom)
                            <option value="{{ $kom->id }}" @selected(old('komisariat_id') == $kom->id)>
                                {{ $kom->code }} — {{ $kom->university }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Divisi Komisariat</label>
                    <select name="division"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                        <option value="">-- Pilih Divisi --</option>
                        @foreach (\App\Enums\Division::cases() as $div)
                            <option value="{{ $div->value }}" @selected(old('division') === $div->value)>
                                {{ $div->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Kementerian Korwil <span class="text-slate-400 font-normal">(Opsional jika pengurus Korwil)</span>
                </label>
                <select name="ministry"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                    <option value="">-- Tidak / Bukan Pengurus Kementerian --</option>
                    @foreach (\App\Enums\KorwilMinistry::cases() as $min)
                        <option value="{{ $min->value }}" @selected(old('ministry') === $min->value)>
                            {{ $min->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Anggota</label>
                    <input type="text" name="member_code" value="{{ old('member_code') }}" placeholder="Opsional"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="08..."
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi</label>
                    <input type="password" name="password_confirmation" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#0B3964]">
                </div>
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                <x-lucide-user-check class="w-4 h-4" />
                <span>Daftar &amp; Masuk</span>
            </x-button>
        </form>

        <p class="text-center text-xs text-slate-500 pt-2 border-t border-slate-100">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#0B3964] hover:underline">Masuk</a>
        </p>
    </div>
@endsection
