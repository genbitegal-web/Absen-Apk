@extends('layouts.app')

@section('title', 'Riwayat Absen - Absensi GenBI Tegal')
@section('page_heading', 'Riwayat Kehadiran')

@section('content')
    <div class="grid grid-cols-3 gap-2.5 md:gap-4 max-w-2xl">
        <div class="app-card p-3.5 md:p-4 text-center">
            <p class="text-lg md:text-xl font-bold text-emerald-700 tabular-nums">{{ $stats['hadir'] }}</p>
            <p class="text-[11px] text-slate-500 font-medium">Hadir</p>
        </div>
        <div class="app-card p-3.5 md:p-4 text-center">
            <p class="text-lg md:text-xl font-bold text-amber-700 tabular-nums">{{ $stats['izin'] }}</p>
            <p class="text-[11px] text-slate-500 font-medium">Izin / Sakit</p>
        </div>
        <div class="app-card p-3.5 md:p-4 text-center">
            <p class="text-lg md:text-xl font-bold text-[#0B3964] tabular-nums">{{ $stats['total'] }}</p>
            <p class="text-[11px] text-slate-500 font-medium">Total</p>
        </div>
    </div>

    <div class="space-y-2.5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 px-0.5">Riwayat Kehadiran Anda</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse ($attendances as $attendance)
                <div style="--motion-delay: {{ min($loop->index * 45, 360) }}ms"
                     class="motion-enter app-card p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase text-[#0B3964]">
                            {{ $attendance->event->level === \App\Enums\EventLevel::Korwil ? 'Korwil Tegal' : ($attendance->event->komisariat->code ?? 'Komisariat') }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 truncate">{{ $attendance->event->title }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $attendance->checked_in_at?->translatedFormat('d M Y, H:i') }} WIB • {{ $attendance->method->label() }}
                        </p>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-md text-[11px] font-bold border
                        {{ $attendance->status === \App\Enums\AttendanceStatus::Hadir ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        {{ $attendance->status->label() }}
                    </span>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-2xl p-8 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                    Anda belum memiliki riwayat presensi.
                </div>
            @endforelse
        </div>
    </div>

    {{ $attendances->links() }}
@endsection
