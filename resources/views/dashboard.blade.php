@extends('layouts.app')

@section('title', 'Beranda - GENDIS')
@section('page_heading', 'Beranda')

@section('content')
    @if ($user->isAdmin())
        {{-- ================= DASHBOARD ADMIN (BI BLUE HERO + MOTION) ================= --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="motion-enter lg:col-span-8 bi-hero text-white rounded-3xl p-5 space-y-4 relative overflow-hidden">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-medium text-sky-200 uppercase tracking-wider">Panel Pengelola</p>
                        <h2 class="text-base md:text-lg font-bold text-white truncate mt-0.5">{{ $user->name }}</h2>
                        <p class="text-xs text-sky-100 mt-0.5 truncate">
                            {{ $user->komisariat->name ?? 'Cakupan Korwil Tegal' }}
                            {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
                            {{ $user->ministry ? '• ' . $user->ministry->label() : '' }}
                        </p>
                    </div>
                    <x-user-avatar :user="$user" size="lg" shape="rounded" class="ring-2 ring-white/30 shadow-md" />
                </div>

                <div class="grid grid-cols-3 gap-2.5 pt-3 border-t border-white/15">
                    <div class="bg-white/12 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-white/20"
                         x-data="numberTicker({{ $manageableEventsCount }})">
                        <p class="text-lg md:text-2xl font-extrabold text-white tabular-nums leading-none" x-text="display">{{ $manageableEventsCount }}</p>
                        <p class="text-[11px] text-sky-100 mt-1">Total Sesi</p>
                    </div>
                    <div class="bg-emerald-400/20 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-emerald-300/30"
                         x-data="numberTicker({{ $openEventsCount }})">
                        <p class="text-lg md:text-2xl font-extrabold text-emerald-200 tabular-nums leading-none" x-text="display">{{ $openEventsCount }}</p>
                        <p class="text-[11px] text-emerald-100 mt-1">Sesi Buka</p>
                    </div>
                    <div class="bg-white/12 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-white/20"
                         x-data="numberTicker({{ $managedMembersCount }})">
                        <p class="text-lg md:text-2xl font-extrabold text-[#F2C94C] tabular-nums leading-none" x-text="display">{{ $managedMembersCount }}</p>
                        <p class="text-[11px] text-sky-100 mt-1">Anggota</p>
                    </div>
                </div>
            </div>

            {{-- Aksi Cepat Admin --}}
            <div class="motion-enter lg:col-span-4 grid grid-cols-2 lg:grid-cols-1 gap-2.5" style="--motion-delay: 80ms">
                <button type="button" @click="openCreateModal = true"
                        class="group app-card p-3.5 md:p-4 text-left hover:-translate-y-0.5 active:scale-[0.98] transition-all duration-200 flex lg:items-center flex-col lg:flex-row gap-2.5 lg:gap-3">
                    <span class="inline-flex w-10 h-10 rounded-full bg-gradient-to-br from-[#0066B2] to-[#003366] text-white items-center justify-center shrink-0 shadow-[0_6px_14px_-2px_rgba(0,75,135,0.4)] ring-1 ring-inset ring-white/25 group-hover:scale-110 transition">
                        <x-lucide-calendar-plus class="w-4 h-4" />
                    </span>
                    <div>
                        <p class="text-xs font-bold text-[#002B5B]">Buat Sesi Baru</p>
                        <p class="text-[11px] text-slate-500">Offline QR / Online</p>
                    </div>
                </button>

                <a href="{{ route('users.index') }}"
                   class="group app-card p-3.5 md:p-4 text-left hover:-translate-y-0.5 active:scale-[0.98] transition-all duration-200 flex lg:items-center flex-col lg:flex-row gap-2.5 lg:gap-3">
                    <span class="inline-flex w-10 h-10 rounded-full bg-gradient-to-br from-[#0072CE] to-[#004B87] text-white items-center justify-center shrink-0 shadow-[0_6px_14px_-2px_rgba(0,114,206,0.4)] ring-1 ring-inset ring-white/25 group-hover:scale-110 transition">
                        <x-lucide-user-plus class="w-4 h-4" />
                    </span>
                    <div>
                        <p class="text-xs font-bold text-[#002B5B]">Kelola Anggota</p>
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
                                <span class="inline-block text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-md {{ $adminEvent->scopeBadgeClass() }}">
                                    {{ $adminEvent->scopeBadgeLabel() }}
                                </span>
                                @if ($restriction = $adminEvent->scopeRestrictionLabel())
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                        {{ $restriction }}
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

        @php
            $rateTone = static function (int $rate, bool $isSelected = false): array {
                if ($isSelected) {
                    return [
                        'vertical' => 'bg-gradient-to-t from-[#00234A] via-[#005CA8] to-[#F2C94C] shadow-[0_8px_22px_-4px_rgba(212,166,52,0.5)]',
                        'horizontal' => 'bg-gradient-to-r from-[#00234A] via-[#005CA8] to-[#F2C94C]',
                        'pill' => 'bg-[#002B5B] text-[#F2C94C] border border-[#F2C94C]/50 ring-2 ring-[#F2C94C]/30',
                        'text' => 'text-[#002B5B]',
                    ];
                }

                if ($rate >= 75) {
                    return [
                        'vertical' => 'bg-gradient-to-t from-[#065F46] via-[#059669] to-[#34D399] shadow-[0_8px_22px_-4px_rgba(16,185,129,0.42)]',
                        'horizontal' => 'bg-gradient-to-r from-[#047857] via-[#10B981] to-[#34D399]',
                        'pill' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                        'text' => 'text-emerald-700',
                    ];
                }

                if ($rate >= 50) {
                    return [
                        'vertical' => 'bg-gradient-to-t from-[#002B5B] via-[#0066B2] to-[#38BDF8] shadow-[0_8px_22px_-4px_rgba(0,114,206,0.42)]',
                        'horizontal' => 'bg-gradient-to-r from-[#003B73] via-[#0066B2] to-[#38BDF8]',
                        'pill' => 'bg-[#EBF4FF] text-[#004B87] border border-[#0066B2]/25',
                        'text' => 'text-[#004B87]',
                    ];
                }

                if ($rate > 0) {
                    return [
                        'vertical' => 'bg-gradient-to-t from-[#B45309] via-[#D4A634] to-[#FDE047] shadow-[0_8px_20px_-4px_rgba(212,166,52,0.42)]',
                        'horizontal' => 'bg-gradient-to-r from-[#B45309] via-[#D4A634] to-[#FACC15]',
                        'pill' => 'bg-amber-50 text-amber-800 border border-amber-200',
                        'text' => 'text-amber-700',
                    ];
                }

                return [
                    'vertical' => 'bg-gradient-to-r from-[#004B87]/35 via-[#38BDF8]/45 to-[#004B87]/35',
                    'horizontal' => 'bg-slate-300',
                    'pill' => 'bg-white text-slate-500 border border-slate-200',
                    'text' => 'text-slate-500',
                ];
            };
        @endphp

        {{-- Statistik Keaktifan Setiap Komisariat — Diagram Batang Vertikal Mewah (Khusus Admin Korwil) --}}
        @if ($user->isAdminKorwil() && $komisariatStats->isNotEmpty())
            @php
                $avgKomisariatRate = (int) round($komisariatStats->avg('rate') ?? 0);
                $totalKomisariatMembers = (int) $komisariatStats->sum('members_count');
            @endphp
            <section class="motion-enter space-y-3" style="--motion-delay: 120ms">
                <div class="bi-chart-card">
                    <div class="h-1 bg-gradient-to-r from-[#D4A634] via-[#F2C94C] to-[#0085E6]"></div>

                    <div class="p-4 sm:p-6 space-y-5">
                        {{-- Header Diagram --}}
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-[#0066B2]">Ringkasan Komisariat</p>
                                <h3 class="text-sm sm:text-base font-extrabold text-[#002B5B] mt-0.5">Statistik Keaktifan Komisariat</h3>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-[11px] tabular-nums">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#004B87]/[0.08] text-[#003B73] border border-[#004B87]/15 font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0066B2]"></span>
                                    Rata-rata: <strong class="font-extrabold">{{ $avgKomisariatRate }}%</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D4A634]"></span>
                                    {{ $totalKomisariatMembers }} Anggota • {{ $komisariatStats->count() }} Komsat
                                </span>
                            </div>
                        </div>

                        {{-- Stage Diagram Batang Vertikal --}}
                        <div class="relative rounded-2xl bg-gradient-to-b from-[#F2F7FE] via-[#F8FBFF] to-white border border-[#004B87]/10 px-3 sm:px-6 pt-6 pb-4">
                            {{-- Garis Referensi Sumbu Y (0% - 100%) --}}
                            <div class="pointer-events-none absolute inset-x-3 sm:inset-x-6 top-[58px] bottom-[88px] flex flex-col justify-between">
                                @foreach ([100, 75, 50, 25, 0] as $tick)
                                    <div class="flex items-center gap-2">
                                        <span class="w-8 text-right font-mono text-[9.5px] text-slate-400 tabular-nums shrink-0">{{ $tick }}%</span>
                                        <div class="flex-1 border-b {{ $tick === 0 ? 'border-solid border-[#004B87]/25' : 'border-dashed border-[#004B87]/12' }}"></div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Batang Komisariat --}}
                            <div class="relative z-10 pl-9 sm:pl-11 grid gap-2 sm:gap-5 items-end"
                                 style="grid-template-columns: repeat({{ $komisariatStats->count() }}, minmax(0, 1fr))">
                                @foreach ($komisariatStats as $kStat)
                                    @php
                                        $kom = $kStat['komisariat'];
                                        $rate = (int) $kStat['rate'];
                                        $isSelected = $filterKomisariat === $kom->id;
                                        $tone = $rateTone($rate, $isSelected);
                                    @endphp
                                    <a href="{{ route('dashboard', array_filter(['komisariat_id' => $isSelected ? null : $kom->id, 'member_q' => $memberSearch])) }}"
                                       title="{{ $kom->university }} — {{ $kStat['hadir_count'] }}/{{ $kStat['eligible_count'] }} hadir"
                                       class="group flex flex-col items-center focus:outline-none">

                                        {{-- Nilai Persentase Di Atas Batang --}}
                                        <span x-data="numberTicker({{ $rate }}, '%')" x-text="`${display}${suffix}`"
                                              class="mb-2 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-display font-extrabold tabular-nums shadow-xs transition-transform duration-200 group-hover:-translate-y-0.5 {{ $tone['pill'] }}">
                                            {{ $rate }}%
                                        </span>

                                        {{-- Pilar Kaca Vertikal --}}
                                        <div class="w-11 sm:w-16 md:w-20 h-44 sm:h-52 rounded-2xl bg-white/85 backdrop-blur-xs border {{ $isSelected ? 'border-[#D4A634] ring-2 ring-[#F2C94C]/35' : 'border-[#004B87]/12 group-hover:border-[#0066B2]/40' }} shadow-[inset_0_2px_8px_rgba(0,43,91,0.06)] p-1 flex items-end relative overflow-hidden transition-all duration-200 group-hover:shadow-[0_12px_24px_-8px_rgba(0,75,135,0.2)]">
                                            <div x-data="progressFill({{ $rate }}, {{ $loop->index * 90 + 60 }})"
                                                 class="w-full rounded-xl relative overflow-hidden transition-all duration-700 ease-out {{ $tone['vertical'] }}"
                                                 :style="width > 0 ? `height: ${width}%` : 'height: 7px'">
                                                <div class="absolute inset-0 bi-bar-gloss pointer-events-none"></div>
                                                <div class="absolute inset-x-0 top-0 h-[2px] bg-white/60 pointer-events-none"></div>
                                            </div>
                                        </div>

                                        {{-- Label Sumbu X --}}
                                        <div class="h-[68px] pt-2.5 w-full text-center flex flex-col items-center justify-start">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-display font-bold tracking-wide transition-colors {{ $isSelected ? 'bg-[#002B5B] text-[#F2C94C]' : 'bg-[#004B87]/10 text-[#002B5B] group-hover:bg-[#004B87] group-hover:text-white' }}">
                                                {{ $kom->code }}
                                            </span>
                                            <p class="text-[10px] font-medium text-slate-600 truncate max-w-full mt-1 px-0.5">
                                                {{ $kom->university }}
                                            </p>
                                            <p class="font-mono text-[9.5px] text-slate-400 tabular-nums truncate max-w-full">
                                                {{ $kStat['members_count'] }} agt • {{ $kStat['hadir_count'] }}/{{ $kStat['eligible_count'] }}
                                            </p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Legenda & Panduan Interaksi --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-slate-500">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-tr from-[#059669] to-[#34D399]"></span>
                                    Optimal (&ge;75%)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-tr from-[#003B73] to-[#38BDF8]"></span>
                                    Baik (50–74%)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm bg-gradient-to-tr from-[#B45309] to-[#FDE047]"></span>
                                    Perlu Dorongan (&lt;50%)
                                </span>
                            </div>
                            <span class="text-[10.5px] text-[#004B87]/75 font-medium">
                                Klik batang komisariat untuk memfilter anggota
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Statistik Keaktifan Setiap Anggota — Diagram Batang Horizontal Mewah --}}
        <section class="motion-enter space-y-3" style="--motion-delay: 180ms">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 px-0.5">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Statistik Keaktifan Anggota</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Diagram perbandingan persentase kehadiran anggota sesuai cakupan kegiatan.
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

            {{-- Diagram Batang Horizontal Anggota (Responsif Desktop & Mobile) --}}
            <div class="bi-chart-card">
                {{-- Skala Sumbu Horizontal Desktop --}}
                <div class="hidden sm:grid sm:grid-cols-12 items-center gap-4 px-5 py-3 bg-gradient-to-r from-[#F3F8FE] to-white border-b border-[#004B87]/10">
                    <div class="sm:col-span-4 text-[10.5px] font-bold uppercase tracking-wider text-[#003B73]/80">
                        Anggota &amp; Komisariat
                    </div>
                    <div class="sm:col-span-6 pr-12 flex items-center justify-between font-mono text-[10px] text-slate-400 tabular-nums">
                        <span>0%</span>
                        <span>25%</span>
                        <span>50%</span>
                        <span>75%</span>
                        <span>100%</span>
                    </div>
                    <div class="sm:col-span-2 text-right text-[10.5px] font-bold uppercase tracking-wider text-[#003B73]/80">
                         Kehadiran
                    </div>
                </div>

                <div class="divide-y divide-[#004B87]/8">
                    @forelse ($memberStats as $row)
                        @php
                            $m = $row['user'];
                            $rate = (int) $row['rate'];
                            $tone = $rateTone($rate);
                            $rank = ($memberStats->currentPage() - 1) * $memberStats->perPage() + $loop->iteration;
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2.5 sm:gap-4 px-4 sm:px-5 py-3.5 hover:bg-[#F5F9FF]/80 transition-colors">
                            {{-- Identitas Anggota --}}
                            <div class="sm:col-span-4 flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-xl shrink-0 flex items-center justify-center font-mono text-[11px] font-bold tabular-nums
                                    {{ $rank === 1 ? 'bg-gradient-to-br from-[#FEF08A] to-[#D4A634] text-[#00234A] shadow-xs' : ($rank <= 3 ? 'bg-[#004B87]/12 text-[#003B73] border border-[#004B87]/20' : 'bg-slate-100 text-slate-500') }}">
                                    #{{ $rank }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $m->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $m->komisariat->code ?? '-' }}
                                        @if ($m->division) • {{ $m->division->label() }} @endif
                                        @if ($m->member_code) • {{ $m->member_code }} @endif
                                    </p>
                                </div>
                            </div>

                            {{-- Batang Horizontal Glossy --}}
                            <div class="sm:col-span-6 flex items-center gap-2.5" x-data="progressFill({{ $rate }}, {{ $loop->index * 45 + 60 }})">
                                <div class="flex-1 h-4.5 rounded-full bg-slate-100 border border-[#004B87]/10 shadow-inner p-0.5 relative overflow-hidden flex items-center">
                                    {{-- Garis Grid 25%, 50%, 75% --}}
                                    <span class="pointer-events-none absolute left-1/4 inset-y-0 border-l border-dashed border-[#004B87]/12"></span>
                                    <span class="pointer-events-none absolute left-1/2 inset-y-0 border-l border-dashed border-[#004B87]/15"></span>
                                    <span class="pointer-events-none absolute left-3/4 inset-y-0 border-l border-dashed border-[#004B87]/12"></span>

                                    <div class="relative z-10 h-full rounded-full overflow-hidden transition-all duration-700 ease-out {{ $tone['horizontal'] }}"
                                         :style="width > 0 ? `width: ${width}%` : 'width: 6px'">
                                        <div class="absolute inset-0 bi-bar-gloss pointer-events-none"></div>
                                    </div>
                                </div>

                                <span class="w-11 text-right text-xs font-display font-extrabold tabular-nums {{ $tone['text'] }}">
                                    {{ $rate }}%
                                </span>
                            </div>

                            {{-- Detail Sesi --}}
                            <div class="sm:col-span-2 flex sm:flex-col items-center sm:items-end justify-between text-[11px] tabular-nums">
                                <span class="font-semibold text-slate-800">{{ $row['hadir_count'] }} / {{ $row['eligible_count'] }} hadir</span>
                                <span class="text-slate-400">Izin/Sakit: {{ $row['izin_count'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-slate-500">
                            Belum ada anggota untuk ditampilkan statistik keaktifannya.
                        </div>
                    @endforelse
                </div>
            </div>

            {{ $memberStats->links() }}
        </section>
    @else
        {{-- ================= DASHBOARD ANGGOTA BIASA (BI BLUE HERO + MOTION) ================= --}}
        <section class="motion-enter bi-hero text-white rounded-3xl p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-sky-200 uppercase tracking-wider">Anggota Aktif</p>
                    <h2 class="text-base md:text-lg font-bold text-white truncate mt-0.5">{{ $user->name }}</h2>
                    <p class="text-xs text-sky-100 mt-0.5 truncate">
                        {{ $user->member_code ? $user->member_code . ' • ' : '' }}{{ $user->komisariat->name ?? 'GenBI Tegal' }}
                        {{ $user->division ? '• Divisi ' . $user->division->label() : '' }}
                        {{ $user->ministry ? '• ' . $user->ministry->label() : '' }}
                    </p>
                </div>
                    <x-user-avatar :user="$user" size="lg" shape="rounded" class="ring-2 ring-white/30 shadow-md" />
                </div>

            <div class="grid grid-cols-3 gap-2.5 pt-3 border-t border-white/15">
                <div class="bg-emerald-400/20 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-emerald-300/30"
                     x-data="numberTicker({{ $hadirCount }})">
                    <p class="text-lg md:text-2xl font-extrabold text-emerald-200 tabular-nums leading-none" x-text="display">{{ $hadirCount }}</p>
                    <p class="text-[11px] text-emerald-100 mt-1">Hadir</p>
                </div>
                <div class="bg-amber-400/20 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-amber-300/30"
                     x-data="numberTicker({{ $izinCount }})">
                    <p class="text-lg md:text-2xl font-extrabold text-amber-200 tabular-nums leading-none" x-text="display">{{ $izinCount }}</p>
                    <p class="text-[11px] text-amber-100 mt-1">Izin / Sakit</p>
                </div>
                <div class="bg-white/12 backdrop-blur-xs rounded-2xl py-2.5 px-3 border border-white/20"
                     x-data="numberTicker({{ $attendanceRate }}, '%')">
                    <p class="text-lg md:text-2xl font-extrabold text-white tabular-nums leading-none" x-text="`${display}${suffix}`">{{ $attendanceRate }}%</p>
                    <p class="text-[11px] text-sky-100 mt-1">Keaktifan</p>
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
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $event->scopeBadgeClass() }}">
                                        {{ $event->scopeBadgeLabel() }}
                                    </span>
                                    @if ($restriction = $event->scopeRestrictionLabel())
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            {{ $restriction }}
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
                                    <x-button @click.stop="attendModalEvent = { id: {{ $event->id }}, title: {{ \Illuminate\Support\Js::from($event->title) }}, isOnline: true, requireProof: {{ $event->require_proof ? 'true' : 'false' }} }"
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

        {{-- Berita & Artikel Terbaru dari genbitegal.com (Slide Horizontal) --}}
        <section x-data="{}" class="motion-enter space-y-3" style="--motion-delay: 110ms">
            <div class="flex items-center justify-between gap-2 px-0.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-[#004B87]/10 text-[#004B87] inline-flex items-center justify-center shrink-0">
                        <x-lucide-newspaper class="w-3.5 h-3.5" />
                    </span>
                    <div class="flex items-baseline gap-2 min-w-0">
                        <h3 class="text-sm md:text-base font-bold text-[#002B5B] truncate">Berita &amp; Artikel Terbaru</h3>
                        <span class="hidden sm:inline text-[11px] font-medium text-slate-400 shrink-0">genbitegal.com</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('dashboard', ['refresh_news' => 1]) }}"
                       class="w-7 h-7 rounded-full bg-white/90 text-[#004B87] border border-[#004B87]/15 hover:bg-[#004B87] hover:text-white inline-flex items-center justify-center shadow-2xs transition"
                       title="Sinkronkan berita &amp; agenda terbaru">
                        <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                    </a>
                    @if ($latestArticles->isNotEmpty())
                        <button type="button"
                                @click="$refs.articlesTrack.scrollBy({ left: -300, behavior: 'smooth' })"
                                aria-label="Geser artikel ke kiri"
                                class="hidden sm:inline-flex w-7 h-7 rounded-full bg-white/90 text-[#003B73] border border-[#004B87]/15 hover:bg-[#004B87] hover:text-white items-center justify-center shadow-2xs transition">
                            <x-lucide-chevron-left class="w-3.5 h-3.5" />
                        </button>
                        <button type="button"
                                @click="$refs.articlesTrack.scrollBy({ left: 300, behavior: 'smooth' })"
                                aria-label="Geser artikel ke kanan"
                                class="hidden sm:inline-flex w-7 h-7 rounded-full bg-white/90 text-[#003B73] border border-[#004B87]/15 hover:bg-[#004B87] hover:text-white items-center justify-center shadow-2xs transition">
                            <x-lucide-chevron-right class="w-3.5 h-3.5" />
                        </button>
                    @endif
                    <a href="{{ $portalArticlesUrl }}" target="_blank" rel="noopener noreferrer"
                       class="ml-1 inline-flex items-center gap-1 text-xs font-semibold text-[#004B87] hover:text-[#0066B2] whitespace-nowrap transition">
                        <span>Semua</span>
                        <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>

            @if ($latestArticles->isNotEmpty())
                <div x-ref="articlesTrack"
                     class="flex gap-3.5 overflow-x-auto snap-x snap-mandatory scroll-smooth no-scrollbar pb-2 -mx-1 px-1">
                    @foreach ($latestArticles as $article)
                        <a href="{{ $article['url'] }}" target="_blank" rel="noopener noreferrer"
                           style="--motion-delay: {{ $loop->index * 55 + 110 }}ms"
                           class="motion-enter w-[78%] sm:w-[272px] md:w-[288px] shrink-0 snap-start group rounded-2xl bg-white/95 border border-[#004B87]/12 shadow-[0_6px_20px_-8px_rgba(0,43,91,0.12)] hover:shadow-[0_14px_28px_-10px_rgba(0,75,135,0.22)] hover:-translate-y-0.5 hover:border-[#0066B2]/35 transition-all duration-200 overflow-hidden flex flex-col">
                            {{-- Thumbnail Artikel --}}
                            <div class="relative aspect-[16/10] bg-gradient-to-br from-[#00234A] via-[#004B87] to-[#0072CE] overflow-hidden">
                                @if ($article['image_url'] !== '')
                                    <img src="{{ $article['image_url'] }}"
                                         alt="{{ $article['title'] }}"
                                         loading="lazy"
                                         onerror="this.style.display='none'"
                                         class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-[#001B3B]/45 via-transparent to-transparent pointer-events-none"></div>
                                <span class="absolute top-2.5 left-2.5 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-[#002B5B] shadow-xs">
                                    {{ $article['category'] }}
                                </span>
                            </div>

                            {{-- Konten Artikel --}}
                            <div class="p-3.5 flex-1 flex flex-col justify-between gap-2.5">
                                <div class="space-y-1.5">
                                    @if ($article['published_label'] !== '')
                                        <p class="inline-flex items-center gap-1 text-[10.5px] text-slate-400 font-medium">
                                            <x-lucide-calendar class="w-3 h-3 text-[#0066B2]/75" />
                                            <span>{{ $article['published_label'] }}</span>
                                        </p>
                                    @endif

                                    <h4 class="text-[13px] font-bold text-[#002B5B] leading-snug line-clamp-2 group-hover:text-[#0066B2] transition-colors">
                                        {{ $article['title'] }}
                                    </h4>

                                    @if ($article['excerpt'] !== '')
                                        <p class="text-[11px] text-slate-500 leading-relaxed line-clamp-2">
                                            {{ $article['excerpt'] }}
                                        </p>
                                    @endif
                                </div>

                                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-semibold text-[#004B87] group-hover:text-[#0066B2]">
                                    <span>Baca artikel</span>
                                    <x-lucide-arrow-up-right class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="app-card p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#004B87]/10 text-[#004B87] flex items-center justify-center shrink-0">
                            <x-lucide-newspaper class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">Berita dari genbitegal.com belum tersedia</p>
                            <p class="text-[11px] text-slate-500 truncate">Artikel terbaru otomatis muncul di sini.</p>
                        </div>
                    </div>
                    <x-button :href="$portalArticlesUrl" target="_blank" rel="noopener noreferrer" variant="outline" size="xs" class="shrink-0">
                        Buka genbitegal.com
                    </x-button>
                </div>
            @endif
        </section>

        {{-- Agenda Mendatang dari Web Utama genbitegal.com (Slide Horizontal) --}}
        <section x-data="{}" class="motion-enter space-y-3" style="--motion-delay: 160ms">
            <div class="flex items-center justify-between gap-2 px-0.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-amber-500/15 text-amber-700 inline-flex items-center justify-center shrink-0">
                        <x-lucide-calendar-days class="w-3.5 h-3.5" />
                    </span>
                    <div class="flex items-baseline gap-2 min-w-0">
                        <h3 class="text-sm md:text-base font-bold text-[#002B5B] truncate">Agenda Mendatang</h3>
                        <span class="hidden sm:inline text-[11px] font-medium text-slate-400 shrink-0">genbitegal.com</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    @if ($upcomingAgendas->isNotEmpty())
                        <button type="button"
                                @click="$refs.agendasTrack.scrollBy({ left: -320, behavior: 'smooth' })"
                                aria-label="Geser agenda ke kiri"
                                class="hidden sm:inline-flex w-7 h-7 rounded-full bg-white/90 text-[#003B73] border border-[#004B87]/15 hover:bg-[#004B87] hover:text-white items-center justify-center shadow-2xs transition">
                            <x-lucide-chevron-left class="w-3.5 h-3.5" />
                        </button>
                        <button type="button"
                                @click="$refs.agendasTrack.scrollBy({ left: 320, behavior: 'smooth' })"
                                aria-label="Geser agenda ke kanan"
                                class="hidden sm:inline-flex w-7 h-7 rounded-full bg-white/90 text-[#003B73] border border-[#004B87]/15 hover:bg-[#004B87] hover:text-white items-center justify-center shadow-2xs transition">
                            <x-lucide-chevron-right class="w-3.5 h-3.5" />
                        </button>
                    @endif
                    <a href="{{ $portalAgendaUrl }}" target="_blank" rel="noopener noreferrer"
                       class="ml-1 inline-flex items-center gap-1 text-xs font-semibold text-[#004B87] hover:text-[#0066B2] whitespace-nowrap transition">
                        <span>Semua</span>
                        <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>

            @if ($upcomingAgendas->isNotEmpty())
                <div x-ref="agendasTrack"
                     class="flex gap-3.5 overflow-x-auto snap-x snap-mandatory scroll-smooth no-scrollbar pb-2 -mx-1 px-1">
                    @foreach ($upcomingAgendas as $agenda)
                        <article x-data="{ expanded: false }"
                                 style="--motion-delay: {{ $loop->index * 55 + 160 }}ms"
                                 class="motion-enter w-[82%] sm:w-[310px] md:w-[335px] shrink-0 snap-start group rounded-2xl bg-white/95 border border-[#004B87]/12 shadow-[0_6px_20px_-8px_rgba(0,43,91,0.12)] hover:shadow-[0_14px_28px_-10px_rgba(0,75,135,0.22)] hover:-translate-y-0.5 hover:border-[#0066B2]/35 transition-all duration-200 overflow-hidden flex flex-col justify-between">
                            <div class="h-1 bg-gradient-to-r from-[#002B5B] via-[#0072CE] to-[#F2C94C]"></div>

                            <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                <div class="space-y-2.5">
                                    {{-- Baris Tanggal & Status --}}
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-baseline gap-1.5 px-2.5 py-1 rounded-xl bg-gradient-to-r from-[#00234A] to-[#004B87] text-white shadow-2xs">
                                            <span class="font-display text-sm font-extrabold text-[#F2C94C] leading-none tabular-nums">
                                                {{ $agenda['day'] !== '' ? $agenda['day'] : '--' }}
                                            </span>
                                            <span class="text-[10.5px] font-semibold uppercase tracking-wide text-sky-100">
                                                {{ $agenda['month'] }} {{ $agenda['year'] }}
                                            </span>
                                        </span>

                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $agenda['status_label'] }}
                                        </span>
                                    </div>

                                    {{-- Judul & Deskripsi --}}
                                    <div>
                                        <h4 class="text-sm font-bold text-[#002B5B] leading-snug group-hover:text-[#0066B2] transition-colors">
                                            {{ $agenda['title'] }}
                                        </h4>

                                        @if ($agenda['description'] !== '')
                                            <p class="mt-1 text-[11px] text-slate-500 leading-relaxed"
                                               :class="expanded ? '' : 'line-clamp-2'">
                                                {{ $agenda['description'] }}
                                            </p>
                                            @if (mb_strlen($agenda['description']) > 95)
                                                <button type="button" @click="expanded = !expanded"
                                                        class="mt-0.5 text-[10.5px] font-semibold text-[#0066B2] hover:underline">
                                                    <span x-text="expanded ? 'Ringkas' : 'Selengkapnya'">Selengkapnya</span>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                {{-- Lokasi & Jam --}}
                                <div class="pt-2.5 border-t border-slate-100 flex items-end justify-between gap-2 text-[11px] text-slate-500">
                                    <div class="min-w-0 space-y-0.5">
                                        @if ($agenda['location'] !== '')
                                            <p class="flex items-center gap-1.5">
                                                <x-lucide-map-pin class="w-3.5 h-3.5 text-[#0066B2] shrink-0" />
                                                <span class="truncate">{{ $agenda['location'] }}</span>
                                            </p>
                                        @endif
                                        @if ($agenda['time'] !== '')
                                            <p class="flex items-center gap-1.5 tabular-nums">
                                                <x-lucide-clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                                <span>{{ $agenda['time'] }}</span>
                                            </p>
                                        @endif
                                    </div>

                                    <a href="{{ $agenda['url'] }}" target="_blank" rel="noopener noreferrer"
                                       aria-label="Lihat detail agenda {{ $agenda['title'] }}"
                                       class="w-7 h-7 rounded-full bg-[#004B87]/8 text-[#004B87] group-hover:bg-[#004B87] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors">
                                        <x-lucide-arrow-up-right class="w-3.5 h-3.5" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="app-card p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#004B87]/10 text-[#004B87] flex items-center justify-center shrink-0">
                            <x-lucide-calendar-days class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">Agenda mendatang dari genbitegal.com belum tersedia</p>
                            <p class="text-[11px] text-slate-500 truncate">Jadwal kegiatan terbaru otomatis muncul di sini.</p>
                        </div>
                    </div>
                    <x-button :href="$portalAgendaUrl" target="_blank" rel="noopener noreferrer" variant="outline" size="xs" class="shrink-0">
                        Lihat Agenda
                    </x-button>
                </div>
            @endif
        </section>
    @endif
@endsection

@push('modals')
    @if ($user->isAdmin())
        @include('events._create-modal')
    @else
        @include('events._online-attend-modal')
    @endif
@endpush
