@extends('layouts.app')

@section('title', 'Kelola & Scan QR - GENDIS')
@section('page_heading', 'Kelola Sesi & Scan QR')

@section('content')
    <div class="md:hidden">
        <h2 class="text-base font-bold text-slate-900">Kelola &amp; Rekap Sesi</h2>
        <p class="text-xs text-slate-500">
            {{ auth()->user()->isAdminKorwil()
                ? 'Seluruh kegiatan Korwil, Kementerian & Komisariat'
                : (auth()->user()->isAdminKementerian()
                    ? auth()->user()->ministry?->label() . ' • Korwil Tegal'
                    : 'Khusus ' . (auth()->user()->komisariat->name ?? 'Komisariat')) }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
        @forelse ($events as $event)
            @php
                $isOpen = $event->status === \App\Enums\EventStatus::Open;
            @endphp
            <div style="--motion-delay: {{ min($loop->index * 45, 360) }}ms"
                 class="motion-enter app-card p-4 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $event->scopeBadgeClass() }}">
                                {{ $event->scopeBadgeLabel() }}
                            </span>
                            @if ($restriction = $event->scopeRestrictionLabel())
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                    {{ $restriction }}
                                </span>
                            @endif
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $event->isOnline() ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $event->mode?->label() ?? 'Offline' }}
                            </span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mt-1.5">{{ $event->title }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5 inline-flex items-center gap-1">
                            <x-lucide-clock class="w-3 h-3 text-slate-400" />
                            {{ $event->starts_at->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-[11px] font-mono font-bold text-[#0B3964] bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
                            {{ $event->token_code }}
                        </span>
                        <span class="block text-[11px] text-slate-500 mt-1 tabular-nums">
                            @if ($event->isOnline())
                                {{ $event->hadir_count }} hadir
                            @else
                                {{ $event->hadir_count }} hadir • {{ $event->tickets_count }} QR
                            @endif
                        </span>
                    </div>
                </div>

                <div class="pt-2.5 border-t border-slate-100 grid grid-cols-3 gap-2">
                    @if ($event->isOnline())
                        <form action="{{ route('events.refresh-token', $event) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="outline" size="sm" class="w-full">
                                <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                                Token
                            </x-button>
                        </form>
                    @else
                        <x-button :href="route('events.scan', $event)" variant="primary" size="sm">
                            <x-lucide-scan-line class="w-3.5 h-3.5" />
                            Scan QR
                        </x-button>
                    @endif

                    <x-button :href="route('events.recap', $event)" variant="soft" size="sm">
                        <x-lucide-clipboard-list class="w-3.5 h-3.5" />
                        Rekap
                    </x-button>

                    @can('update', $event)
                        <form action="{{ route('events.toggle-status', $event) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" :variant="$isOpen ? 'danger-soft' : 'success-soft'" size="sm" class="w-full">
                                {{ $isOpen ? 'Tutup' : 'Buka' }}
                            </x-button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl p-8 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                Belum ada kegiatan yang dapat dikelola. Tekan tombol <strong>Buat Sesi</strong> untuk menambahkan sesi baru.
            </div>
        @endforelse
    </div>

    {{ $events->links() }}
@endsection

@push('modals')
    @include('events._create-modal')
@endpush
