@extends('layouts.app')

@section('title', 'Tiket QR Absen - ' . $event->title)
@section('page_heading', 'Tiket QR Presensi')

@section('content')
    <div class="max-w-md mx-auto space-y-4">
        <div class="flex items-center justify-between">
            <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}"
               class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
                <x-lucide-arrow-left class="w-3.5 h-3.5" />
                Kembali
            </a>
            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase
                {{ $event->level === \App\Enums\EventLevel::Korwil ? 'bg-slate-900 text-white' : ($event->level === \App\Enums\EventLevel::Divisi ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                @if ($event->level === \App\Enums\EventLevel::Korwil)
                    Korwil Tegal
                @elseif ($event->level === \App\Enums\EventLevel::Divisi)
                    {{ $event->komisariat->code ?? 'Komsat' }} • Divisi {{ $event->division?->label() }}
                @else
                    {{ $event->komisariat->code ?? 'Komisariat' }}
                @endif
            </span>
        </div>

        <div class="app-card overflow-hidden">
            <div class="bg-[#0B3964] text-white px-5 py-4 text-center space-y-1">
                <p class="text-[10px] uppercase tracking-widest text-blue-200 font-semibold">Tiket Presensi Pribadi</p>
                <h2 class="text-base font-bold leading-snug">{{ $event->title }}</h2>
                <p class="text-xs text-blue-100">
                    {{ $event->starts_at->translatedFormat('d M Y, H:i') }} WIB
                    @if ($event->location) • {{ $event->location }} @endif
                </p>
            </div>

            <div class="p-6 flex flex-col items-center text-center space-y-4">
                @if ($attendance)
                    <div class="w-full bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3 text-xs font-semibold inline-flex items-center justify-center gap-2">
                        <x-lucide-check-circle-2 class="w-4 h-4 shrink-0" />
                        <span>
                            Tercatat <strong>{{ $attendance->status->label() }}</strong>
                            ({{ $attendance->checked_in_at?->translatedFormat('d M Y, H:i') }} WIB)
                        </span>
                    </div>
                @elseif ($event->status !== \App\Enums\EventStatus::Open)
                    <div class="w-full bg-slate-100 text-slate-600 rounded-xl p-3 text-xs font-medium">
                        Sesi presensi saat ini berstatus <strong>{{ $event->status->label() }}</strong>.
                    </div>
                @else
                    <div class="w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl p-3 text-xs font-medium">
                        Tunjukkan QR Code ini kepada <strong>Admin / Panitia</strong> di lokasi kegiatan untuk dipindai.
                    </div>
                @endif

                <div class="p-3.5 bg-white rounded-2xl border-2 border-slate-200">
                    {!! $qrSvg !!}
                </div>

                <div class="space-y-1">
                    <p class="text-sm font-bold text-slate-900">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $user->komisariat->name ?? 'Korwil Tegal' }} • {{ $user->member_code ?? $user->email }}
                    </p>
                    <p class="text-[11px] font-mono bg-slate-100 border border-slate-200 text-slate-700 px-3 py-1 rounded-lg inline-block mt-1 select-all">
                        {{ $ticket->qr_token }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
