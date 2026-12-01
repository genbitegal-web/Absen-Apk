@extends('layouts.app')

@section('title', 'Rekap Kehadiran - ' . $event->title)
@section('page_heading', 'Rekap Kehadiran Peserta')

@section('content')
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('events.manage') }}" class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
            <x-lucide-arrow-left class="w-3.5 h-3.5" />
            Kembali ke Kelola
        </a>
        <div class="flex items-center gap-2">
            @if ($event->isOnline())
                <form action="{{ route('events.refresh-token', $event) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="outline" size="sm">
                        <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                        Acak Token
                    </x-button>
                </form>
            @else
                <x-button :href="route('events.scan', $event)" variant="primary" size="sm">
                    <x-lucide-scan-line class="w-3.5 h-3.5" />
                    Scan QR
                </x-button>
            @endif
            <x-button :href="route('events.export', $event)" variant="success" size="sm">
                <x-lucide-download class="w-3.5 h-3.5" />
                Unduh CSV
            </x-button>
        </div>
    </div>

    <div class="app-card p-4 md:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
        <div class="space-y-1">
            <span class="inline-block text-[10px] font-bold uppercase px-2 py-0.5 rounded-md bg-slate-100 text-[#0B3964]">
                @if ($event->level === \App\Enums\EventLevel::Korwil)
                    Korwil Tegal
                @elseif ($event->level === \App\Enums\EventLevel::Divisi)
                    {{ $event->komisariat->name ?? 'Komisariat' }} • Divisi {{ $event->division?->label() }} ({{ $event->is_division_only ? 'Khusus Divisi' : 'Satu Komsat' }})
                @else
                    {{ $event->komisariat->name ?? 'Komisariat' }}
                @endif
            </span>
            <h2 class="text-sm md:text-base font-bold text-slate-900">{{ $event->title }}</h2>
        </div>
        <p class="text-xs text-slate-500 tabular-nums">
            Token: <strong class="font-mono text-slate-800">{{ $event->token_code }}</strong> • Total tercatat: <strong class="text-slate-900">{{ $event->attendances->count() }}</strong>
        </p>
    </div>

    {{-- Desktop Table View --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <th class="px-4 py-3">Peserta</th>
                    <th class="px-4 py-3">Komisariat</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Waktu / Metode</th>
                    <th class="px-4 py-3 text-right">Ubah Status Manual</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse ($eligibleMembers as $member)
                    @php
                        $attendance = $attendanceMap->get($member->id);
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-900">{{ $member->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $member->member_code ?? $member->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $member->komisariat->code ?? 'Korwil' }}</td>
                        <td class="px-4 py-3">
                            @if ($attendance)
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ $attendance->status->label() }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-500">
                                    Belum Absen
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-500 tabular-nums space-y-1">
                            <div>{{ $attendance ? ($attendance->checked_in_at?->format('d/m H:i') . ' • ' . $attendance->method->label()) : '-' }}</div>
                            @if ($attendance?->notes)
                                <p class="text-[11px] text-slate-600 line-clamp-2 max-w-xs">{{ $attendance->notes }}</p>
                            @endif
                            @if ($attendance?->proof_path)
                                <a href="{{ route('events.proof', $attendance) }}" target="_blank"
                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0B3964] hover:underline">
                                    <x-lucide-image class="w-3 h-3" />
                                    Lihat Bukti
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @can('recordManualAttendance', [$event, $member])
                                <form action="{{ route('events.attend', $event) }}" method="POST" class="inline-flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                                    <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                        @foreach (\App\Enums\AttendanceStatus::cases() as $statusOption)
                                            <option value="{{ $statusOption->value }}" @selected($attendance?->status === $statusOption)>
                                                {{ $statusOption->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-button type="submit" variant="dark" size="xs">
                                        Simpan
                                    </x-button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">
                            Belum ada anggota dalam cakupan kegiatan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card View --}}
    <div class="md:hidden space-y-2.5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 px-0.5">Daftar Peserta</h3>

        @forelse ($eligibleMembers as $member)
            @php
                $attendance = $attendanceMap->get($member->id);
            @endphp
            <div class="bg-white rounded-2xl p-3.5 border border-slate-200 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $member->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">
                            {{ $member->komisariat->code ?? 'Korwil' }} • {{ $member->member_code ?? $member->email }}
                        </p>
                    </div>
                    @if ($attendance)
                        <span class="shrink-0 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $attendance->status->label() }} ({{ $attendance->method->value }})
                        </span>
                    @else
                        <span class="shrink-0 px-2.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-500">
                            Belum Absen
                        </span>
                    @endif
                </div>

                @if ($attendance && ($attendance->notes || $attendance->proof_path))
                    <div class="bg-slate-50 rounded-xl p-2.5 text-[11px] text-slate-600 space-y-1.5 border border-slate-100">
                        @if ($attendance->notes)
                            <p>{{ $attendance->notes }}</p>
                        @endif
                        @if ($attendance->proof_path)
                            <a href="{{ route('events.proof', $attendance) }}" target="_blank"
                               class="inline-flex items-center gap-1 font-semibold text-[#0B3964] hover:underline">
                                <x-lucide-image class="w-3 h-3" />
                                Lihat Screenshot Bukti
                            </a>
                        @endif
                    </div>
                @endif

                @can('recordManualAttendance', [$event, $member])
                    <form action="{{ route('events.attend', $event) }}" method="POST" class="flex items-center gap-2 pt-2 border-t border-slate-100">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                        <select name="status" class="flex-1 rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                            @foreach (\App\Enums\AttendanceStatus::cases() as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($attendance?->status === $statusOption)>
                                    {{ $statusOption->label() }}
                                </option>
                            @endforeach
                        </select>
                        <x-button type="submit" variant="dark" size="xs">
                            Simpan
                        </x-button>
                    </form>
                @endcan
            </div>
        @empty
            <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                Belum ada anggota dalam cakupan kegiatan ini.
            </div>
        @endforelse
    </div>
@endsection
