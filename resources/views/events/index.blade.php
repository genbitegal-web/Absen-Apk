@extends('layouts.app')

@section('title', 'Kegiatan - Absensi GenBI Tegal')
@section('page_heading', 'Daftar Kegiatan')

@section('content')
    <div class="segmented-bar no-scrollbar">
        <a href="{{ route('events.index') }}"
           class="segmented-item {{ $filterLevel === '' ? 'segmented-item-active' : 'segmented-item-idle' }}">
            Semua Kegiatan
        </a>
        <a href="{{ route('events.index', ['level' => 'korwil']) }}"
           class="segmented-item {{ $filterLevel === 'korwil' ? 'segmented-item-active' : 'segmented-item-idle' }}">
            Tingkat Korwil
        </a>
        <a href="{{ route('events.index', ['level' => 'komisariat']) }}"
           class="segmented-item {{ $filterLevel === 'komisariat' ? 'segmented-item-active' : 'segmented-item-idle' }}">
            Komisariat
        </a>
        <a href="{{ route('events.index', ['level' => 'divisi']) }}"
           class="segmented-item {{ $filterLevel === 'divisi' ? 'segmented-item-active' : 'segmented-item-idle' }}">
            Divisi
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
        @forelse ($events as $event)
            @php
                $myAttendance = $event->attendances->first();
                $isOpen = $event->status === \App\Enums\EventStatus::Open;
            @endphp

            <article style="--motion-delay: {{ min($loop->index * 45, 360) }}ms"
                     class="motion-enter app-card p-4 flex flex-col justify-between gap-3">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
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

                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border
                                {{ $isOpen ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                @if ($isOpen)
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-600"></span>
                                    </span>
                                @endif
                                {{ $event->status->label() }}
                            </span>

                            @if ($event->level === \App\Enums\EventLevel::Korwil && ! $event->is_all_komisariats)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-600">
                                    {{ $event->targetKomisariats->pluck('code')->join(', ') }}
                                </span>
                            @endif
                        </div>

                        <span class="text-[11px] text-slate-500 font-medium tabular-nums shrink-0">
                            {{ $event->attendances_count }} hadir
                        </span>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold text-slate-900 leading-snug">{{ $event->title }}</h2>
                        @if ($event->description)
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $event->description }}</p>
                        @endif
                        <div class="mt-2 flex flex-col gap-1 text-xs text-slate-500">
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
                </div>

                @if (! auth()->user()->isAdmin())
                    <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        @if ($myAttendance)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-full">
                                <x-lucide-check-circle-2 class="w-4 h-4" />
                                Tercatat: {{ $myAttendance->status->label() }}
                            </span>
                            @if ($event->isOffline())
                                <x-button :href="route('events.ticket', $event)" variant="outline" size="sm">
                                    Tiket QR
                                </x-button>
                            @endif
                        @elseif ($isOpen && $event->isOnline())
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
                        @elseif ($isOpen)
                            <x-button :href="route('events.ticket', $event)" variant="primary" size="md" class="flex-1">
                                <x-lucide-qr-code class="w-4 h-4" />
                                Tampilkan QR Absen Saya
                            </x-button>
                            <x-button @click.stop="attendModalEvent = { id: {{ $event->id }}, title: {{ \Illuminate\Support\Js::from($event->title) }}, isOnline: false, requireProof: false }" variant="outline" size="md">
                                <x-lucide-key-round class="w-3.5 h-3.5" />
                                Token
                            </x-button>
                        @else
                            <span class="text-xs text-slate-400 italic">Sesi presensi {{ strtolower($event->status->label()) }}</span>
                        @endif
                    </div>
                @else
                    @can('update', $event)
                        <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-mono bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg border border-slate-200">
                                Token: {{ $event->token_code }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                @if ($event->isOnline())
                                    <form action="{{ route('events.refresh-token', $event) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="outline" size="xs">
                                            <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                                            Acak Token
                                        </x-button>
                                    </form>
                                @else
                                    <x-button :href="route('events.scan', $event)" variant="primary" size="xs">
                                        <x-lucide-scan-line class="w-3.5 h-3.5" />
                                        Scan QR
                                    </x-button>
                                @endif
                                <x-button :href="route('events.recap', $event)" variant="soft" size="xs">
                                    Rekap
                                </x-button>
                            </div>
                        </div>
                    @endcan
                @endif
            </article>
        @empty
            <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl p-8 text-center border border-dashed border-slate-300">
                <x-lucide-calendar-off class="w-8 h-8 text-slate-300 mx-auto mb-2" />
                <p class="text-sm font-semibold text-slate-700">Belum ada kegiatan</p>
                <p class="text-xs text-slate-400 mt-1">Kegiatan tingkat Korwil maupun Komisariat Anda akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    <div class="pt-1">
        {{ $events->links() }}
    </div>
@endsection

@push('modals')
    @if (! auth()->user()->isAdmin())
        @include('events._online-attend-modal')
    @else
        @include('events._create-modal')
    @endif
@endpush
