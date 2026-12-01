@extends('layouts.app')

@section('title', 'Beranda - Absensi GenBI Tegal')
@section('page_heading', 'Beranda')

@section('content')
    @if ($user->isAdmin())
        {{-- ================= DASHBOARD ADMIN ================= --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-8 app-card p-4 md:p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-medium text-slate-500">Panel Pengelola</p>
                        <h2 class="text-base md:text-lg font-bold text-slate-900 truncate">{{ $user->name }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">
                            {{ $user->komisariat->name ?? 'Cakupan Korwil Tegal' }}
                            {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
                        </p>
                    </div>
                    <div class="w-10 h-10 md:w-11 md:h-11 shrink-0 rounded-xl bg-slate-100 border border-slate-200 text-[#0B3964] flex items-center justify-center font-bold text-xs">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5 pt-3 border-t border-slate-100">
                    <div class="bg-slate-50 rounded-xl py-2.5 px-3 border border-slate-100">
                        <p class="text-lg md:text-xl font-bold text-slate-900 tabular-nums leading-none">{{ $manageableEventsCount }}</p>
                        <p class="text-[11px] text-slate-500 mt-1">Total Sesi</p>
                    </div>
                    <div class="bg-emerald-50/70 rounded-xl py-2.5 px-3 border border-emerald-100">
                        <p class="text-lg md:text-xl font-bold text-emerald-700 tabular-nums leading-none">{{ $openEventsCount }}</p>
                        <p class="text-[11px] text-emerald-700/80 mt-1">Sesi Buka</p>
                    </div>
                    <div class="bg-slate-50 rounded-xl py-2.5 px-3 border border-slate-100">
                        <p class="text-lg md:text-xl font-bold text-[#0B3964] tabular-nums leading-none">{{ $managedMembersCount }}</p>
                        <p class="text-[11px] text-slate-500 mt-1">Anggota</p>
                    </div>
                </div>
            </div>

            {{-- Aksi Cepat Admin --}}
            <div class="lg:col-span-4 grid grid-cols-2 lg:grid-cols-1 gap-2.5">
                <button type="button" @click="openCreateModal = true"
                        class="group app-card p-3.5 md:p-4 text-left hover:border-[#0B3964]/40 hover:-translate-y-0.5 active:scale-[0.98] transition-all duration-200 flex lg:items-center flex-col lg:flex-row gap-2.5 lg:gap-3">
                    <span class="inline-flex w-10 h-10 rounded-full bg-[#0B3964] text-white items-center justify-center shrink-0 shadow-[0_4px_12px_-2px_rgba(11,57,100,0.35)] ring-1 ring-inset ring-white/20 group-hover:scale-105 transition">
                        <x-lucide-calendar-plus class="w-4 h-4" />
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-900">Buat Sesi Baru</p>
                        <p class="text-[11px] text-slate-500">Terbitkan QR anggota</p>
                    </div>
                </button>

                <a href="{{ route('users.index') }}"
                   class="group app-card p-3.5 md:p-4 text-left hover:border-emerald-600/40 hover:-translate-y-0.5 active:scale-[0.98] transition-all duration-200 flex lg:items-center flex-col lg:flex-row gap-2.5 lg:gap-3">
                    <span class="inline-flex w-10 h-10 rounded-full bg-emerald-600 text-white items-center justify-center shrink-0 shadow-[0_4px_12px_-2px_rgba(5,150,105,0.35)] ring-1 ring-inset ring-white/20 group-hover:scale-105 transition">
                        <x-lucide-user-plus class="w-4 h-4" />
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-900">Kelola Anggota</p>
                        <p class="text-[11px] text-slate-500">Tambah &amp; atur role</p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Sesi Aktif Siap Scan QR --}}
        <section class="space-y-3">
            <div class="flex items-center justify-between px-0.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Sesi Aktif • Siap Scan QR</h3>
                <a href="{{ route('events.manage') }}" class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
                    Semua <x-lucide-chevron-right class="w-3.5 h-3.5" />
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @forelse ($manageableOpenEvents as $adminEvent)
                    <div class="app-card p-4 space-y-3 flex flex-col justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-block text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-md
                                    {{ $adminEvent->level === \App\Enums\EventLevel::Korwil ? 'bg-slate-900 text-white' : ($adminEvent->level === \App\Enums\EventLevel::Divisi ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                                    @if ($adminEvent->level === \App\Enums\EventLevel::Korwil)
                                        Korwil Tegal
                                    @elseif ($adminEvent->level === \App\Enums\EventLevel::Divisi)
                                        {{ $adminEvent->komisariat->code ?? 'Komsat' }} • Divisi {{ $adminEvent->division?->label() }}
                                    @else
                                        {{ $adminEvent->komisariat->code ?? 'Komisariat' }}
                                    @endif
                                </span>
                                @if ($adminEvent->level === \App\Enums\EventLevel::Divisi)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                        {{ $adminEvent->is_division_only ? 'Khusus Divisi' : 'Satu Komsat' }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $adminEvent->isOnline() ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $adminEvent->mode?->label() ?? 'Offline' }}
                                </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-900 truncate mt-1.5">{{ $adminEvent->title }}</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                @if ($adminEvent->isOnline())
                                    {{ $adminEvent->attendances_count }} hadir • Token: <strong class="font-mono text-slate-800">{{ $adminEvent->token_code }}</strong>
                                @else
                                    {{ $adminEvent->attendances_count }} hadir • {{ $adminEvent->tickets_count }} tiket QR diterbitkan
                                @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2.5 border-t border-slate-100">
                            @if ($adminEvent->isOnline())
                                <form action="{{ route('events.refresh-token', $adminEvent) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="outline" size="sm" class="w-full">
                                        <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                                        Acak Token
                                    </x-button>
                                </form>
                            @else
                                <x-button :href="route('events.scan', $adminEvent)" variant="primary" size="sm">
                                    <x-lucide-scan-line class="w-3.5 h-3.5" />
                                    Scan QR Peserta
                                </x-button>
                            @endif
                            <x-button :href="route('events.recap', $adminEvent)" variant="soft" size="sm">
                                <x-lucide-clipboard-list class="w-3.5 h-3.5" />
                                Rekap
                            </x-button>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 bg-white rounded-2xl p-6 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                        Belum ada sesi kegiatan aktif. Tekan <strong>Buat Sesi</strong> untuk memulai kegiatan baru.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Statistik Keaktifan Setiap Komisariat (Khusus Admin Korwil) --}}
        @if ($user->isAdminKorwil() && $komisariatStats->isNotEmpty())
            <section class="space-y-3">
                <div class="flex items-center justify-between px-0.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Statistik Keaktifan Komisariat</h3>
                    <span class="text-[11px] text-slate-500">{{ $komisariatStats->count() }} Komisariat</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($komisariatStats as $kStat)
                        @php
                            $kom = $kStat['komisariat'];
                            $isSelected = $filterKomisariat === $kom->id;
                        @endphp
                        <a href="{{ route('dashboard', array_filter(['komisariat_id' => $isSelected ? null : $kom->id, 'member_q' => $memberSearch])) }}"
                           class="app-card p-4 space-y-3 hover:border-[#0B3964]/40 transition {{ $isSelected ? 'ring-2 ring-[#0B3964]' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-[#0B3964] border border-slate-200">
                                        {{ $kom->code }}
                                    </span>
                                    <p class="text-xs font-bold text-slate-900 truncate mt-1.5">{{ $kom->university }}</p>
                                </div>
                                <span class="text-base font-extrabold tabular-nums {{ $kStat['rate'] >= 75 ? 'text-emerald-700' : ($kStat['rate'] >= 50 ? 'text-[#0B3964]' : 'text-amber-700') }}">
                                    {{ $kStat['rate'] }}%
                                </span>
                            </div>

                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300 {{ $kStat['rate'] >= 75 ? 'bg-emerald-600' : ($kStat['rate'] >= 50 ? 'bg-[#0B3964]' : 'bg-amber-500') }}"
                                     style="width: {{ $kStat['rate'] }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-slate-500 tabular-nums pt-1 border-t border-slate-100">
                                <span>{{ $kStat['members_count'] }} anggota</span>
                                <span>{{ $kStat['hadir_count'] }}/{{ $kStat['eligible_count'] }} hadir</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Statistik Keaktifan Setiap Anggota --}}
        <section class="space-y-3">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 px-0.5">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Statistik Keaktifan Anggota</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Menampilkan persentase kehadiran anggota pada kegiatan yang sesuai cakupan.
                    </p>
                </div>

                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                    @if ($filterKomisariat > 0)
                        <input type="hidden" name="komisariat_id" value="{{ $filterKomisariat }}">
                    @endif
                    <div class="relative flex-1 md:w-56">
                        <x-lucide-search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input type="search" name="member_q" value="{{ $memberSearch }}" placeholder="Cari nama / kode..."
                               class="w-full rounded-full border border-slate-300 bg-white pl-8 pr-3 py-1.5 text-xs focus:outline-none focus:border-[#0B3964]">
                    </div>
                    <x-button type="submit" variant="dark" size="xs">Cari</x-button>
                </form>
            </div>

            @if ($user->isAdminKorwil() && $komisariats->isNotEmpty())
                <div class="segmented-bar no-scrollbar">
                    <a href="{{ route('dashboard', array_filter(['member_q' => $memberSearch])) }}"
                       class="segmented-item {{ $filterKomisariat === 0 ? 'segmented-item-active' : 'segmented-item-idle' }}">
                        Semua Komsat
                    </a>
                    @foreach ($komisariats as $kom)
                        <a href="{{ route('dashboard', array_filter(['komisariat_id' => $kom->id, 'member_q' => $memberSearch])) }}"
                           class="segmented-item {{ $filterKomisariat === $kom->id ? 'segmented-item-active' : 'segmented-item-idle' }}">
                            {{ $kom->code }}
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Desktop Table --}}
            <div class="hidden md:block app-card overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3">Komisariat &amp; Divisi</th>
                            <th class="px-4 py-3 text-center">Hadir / Sesi</th>
                            <th class="px-4 py-3 text-center">Izin / Sakit</th>
                            <th class="px-4 py-3">Keaktifan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($memberStats as $row)
                            @php
                                $m = $row['user'];
                                $rate = $row['rate'];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-900">{{ $m->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $m->member_code ?? $m->email }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-semibold text-slate-800">{{ $m->komisariat->code ?? '-' }}</span>
                                    @if ($m->division)
                                        <span class="text-slate-500">• {{ $m->division->label() }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-semibold text-slate-800 tabular-nums">
                                    {{ $row['hadir_count'] }} / {{ $row['eligible_count'] }}
                                </td>
                                <td class="px-4 py-3 text-center text-slate-600 tabular-nums">
                                    {{ $row['izin_count'] }}
                                </td>
                                <td class="px-4 py-3 w-48">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full {{ $rate >= 75 ? 'bg-emerald-600' : ($rate >= 50 ? 'bg-[#0B3964]' : 'bg-amber-500') }}"
                                                 style="width: {{ $rate }}%"></div>
                                        </div>
                                        <span class="w-10 text-right font-bold tabular-nums {{ $rate >= 75 ? 'text-emerald-700' : ($rate >= 50 ? 'text-[#0B3964]' : 'text-amber-700') }}">
                                            {{ $rate }}%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">
                                    Belum ada anggota untuk ditampilkan statistik keaktifannya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card List --}}
            <div class="md:hidden space-y-2.5">
                @forelse ($memberStats as $row)
                    @php
                        $m = $row['user'];
                        $rate = $row['rate'];
                    @endphp
                    <div class="app-card p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $m->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    {{ $m->komisariat->code ?? '-' }}
                                    @if ($m->division) • Divisi {{ $m->division->label() }} @endif
                                    @if ($m->member_code) • {{ $m->member_code }} @endif
                                </p>
                            </div>
                            <span class="shrink-0 text-xs font-extrabold tabular-nums px-2 py-0.5 rounded-full {{ $rate >= 75 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($rate >= 50 ? 'bg-slate-100 text-[#0B3964]' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                {{ $rate }}%
                            </span>
                        </div>

                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $rate >= 75 ? 'bg-emerald-600' : ($rate >= 50 ? 'bg-[#0B3964]' : 'bg-amber-500') }}"
                                 style="width: {{ $rate }}%"></div>
                        </div>

                        <div class="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                            <span>Hadir: <strong class="text-slate-800">{{ $row['hadir_count'] }} / {{ $row['eligible_count'] }}</strong> sesi</span>
                            <span>Izin/Sakit: {{ $row['izin_count'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                        Belum ada anggota untuk ditampilkan statistik keaktifannya.
                    </div>
                @endforelse
            </div>

            {{ $memberStats->links() }}
        </section>
    @else
        {{-- ================= DASHBOARD ANGGOTA BIASA ================= --}}
        <section class="app-card p-4 md:p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-slate-500">Anggota Aktif</p>
                    <h2 class="text-base md:text-lg font-bold text-slate-900 truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        {{ $user->member_code ? $user->member_code . ' • ' : '' }}{{ $user->komisariat->name ?? 'GenBI Tegal' }}
                        {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
                    </p>
                </div>
                <div class="w-10 h-10 md:w-11 md:h-11 shrink-0 rounded-xl bg-[#0B3964] text-white flex items-center justify-center font-bold text-xs">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5 pt-3 border-t border-slate-100">
                <div class="bg-emerald-50/70 rounded-xl py-2.5 px-3 border border-emerald-100">
                    <p class="text-lg md:text-xl font-bold text-emerald-700 tabular-nums leading-none">{{ $hadirCount }}</p>
                    <p class="text-[11px] text-emerald-700/80 mt-1">Hadir</p>
                </div>
                <div class="bg-amber-50/70 rounded-xl py-2.5 px-3 border border-amber-100">
                    <p class="text-lg md:text-xl font-bold text-amber-700 tabular-nums leading-none">{{ $izinCount }}</p>
                    <p class="text-[11px] text-amber-700/80 mt-1">Izin / Sakit</p>
                </div>
                <div class="bg-slate-50 rounded-xl py-2.5 px-3 border border-slate-100">
                    <p class="text-lg md:text-xl font-bold text-[#0B3964] tabular-nums leading-none">{{ $attendanceRate }}%</p>
                    <p class="text-[11px] text-slate-500 mt-1">Keaktifan</p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6">
            {{-- Kegiatan Sedang Dibuka --}}
            <section class="lg:col-span-7 space-y-3">
                <div class="flex items-center justify-between px-0.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Kegiatan Sedang Dibuka</h3>
                    <a href="{{ route('events.index') }}" class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
                        Semua <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse ($activeEvents as $event)
                        @php
                            $myAttendance = $event->attendances->first();
                        @endphp
                        <article class="app-card p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide
                                        {{ $event->level === \App\Enums\EventLevel::Korwil ? 'bg-slate-900 text-white' : ($event->level === \App\Enums\EventLevel::Divisi ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                                        @if ($event->level === \App\Enums\EventLevel::Korwil)
                                            Korwil Tegal
                                        @elseif ($event->level === \App\Enums\EventLevel::Divisi)
                                            {{ $event->komisariat->code ?? 'Komsat' }} • Divisi {{ $event->division?->label() }}
                                        @else
                                            {{ $event->komisariat->code ?? 'Komisariat' }}
                                        @endif
                                    </span>
                                    @if ($event->level === \App\Enums\EventLevel::Divisi)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            {{ $event->is_division_only ? 'Khusus Divisi' : 'Satu Komsat' }}
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $event->isOnline() ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $event->mode?->label() ?? 'Offline' }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
                                    </span>
                                    Dibuka
                                </span>
                            </div>

                            <div>
                                <h4 class="text-sm font-bold text-slate-900">{{ $event->title }}</h4>
                                <div class="mt-1.5 flex flex-col gap-1 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-lucide-clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                        {{ $event->starts_at->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                    @if ($event->location)
                                        <span class="inline-flex items-center gap-1.5">
                                            @if ($event->isOnline())
                                                <x-lucide-video class="w-3.5 h-3.5 text-sky-500 shrink-0" />
                                            @else
                                                <x-lucide-map-pin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                            @endif
                                            {{ $event->location }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-2">
                                @if ($myAttendance)
                                    <span class="flex-1 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 py-2 px-3 rounded-full">
                                        <x-lucide-check-circle-2 class="w-4 h-4" />
                                        Tercatat {{ $myAttendance->status->label() }}
                                    </span>
                                    @if ($event->isOffline())
                                        <x-button :href="route('events.ticket', $event)" variant="outline" size="sm">
                                            Tiket QR
                                        </x-button>
                                    @endif
                                @elseif ($event->isOnline())
                                    <x-button @click="attendModalEvent = { id: {{ $event->id }}, title: @js($event->title), isOnline: true, requireProof: {{ $event->require_proof ? 'true' : 'false' }} }"
                                              variant="primary" size="md" class="flex-1">
                                        <x-lucide-video class="w-4 h-4" />
                                        Isi Presensi Online
                                    </x-button>
                                    @if ($event->meeting_url)
                                        <x-button :href="$event->meeting_url" target="_blank" rel="noopener" variant="outline" size="md">
                                            <x-lucide-external-link class="w-3.5 h-3.5" />
                                            Meeting
                                        </x-button>
                                    @endif
                                @else
                                    <x-button :href="route('events.ticket', $event)" variant="primary" size="md" class="flex-1">
                                        <x-lucide-qr-code class="w-4 h-4" />
                                        Tampilkan QR Absen Saya
                                    </x-button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                            Belum ada kegiatan yang sedang membuka presensi saat ini.
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Aktivitas Presensi Terakhir --}}
            <section class="lg:col-span-5 space-y-3">
                <div class="flex items-center justify-between px-0.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat Terbaru</h3>
                    <a href="{{ route('attendance.history') }}" class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
                        Selengkapnya <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
                    @forelse ($recentAttendances as $item)
                        <div class="p-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $item->event->title }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $item->checked_in_at?->translatedFormat('d M Y, H:i') }} • {{ $item->method->label() }}
                                </p>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-md text-[10px] font-bold border
                                {{ $item->status === \App\Enums\AttendanceStatus::Hadir ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                {{ $item->status->label() }}
                            </span>
                        </div>
                    @empty
                        <div class="p-5 text-center text-xs text-slate-400">
                            Belum ada riwayat presensi tercatat.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
@endsection

@push('modals')
    @if ($user->isAdmin())
        @include('events._create-modal')
    @else
        @include('events._online-attend-modal')
    @endif
@endpush
