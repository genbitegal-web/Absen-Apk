<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0B3964">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="GenBI Absen">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Absensi GenBI Korwil Tegal')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-dvh bg-slate-100 text-slate-900 selection:bg-blue-100">
    <div x-data="{ openCreateModal: false, openUserModal: false, attendModalEvent: null }"
         class="relative min-h-dvh flex flex-col md:flex-row">

        {{-- ================= DESKTOP SIDEBAR (Web Version) ================= --}}
        <aside class="hidden md:flex md:w-64 lg:w-72 md:flex-col md:fixed md:inset-y-0 bg-white border-r border-slate-200 z-30">
            <div class="h-1 bg-[#0B3964]"></div>

            {{-- Brand --}}
            <a href="{{ route('dashboard') }}" class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Tegal" class="w-9 h-9 rounded-lg shrink-0">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 leading-tight truncate">GenBI Korwil Tegal</p>
                    <p class="text-[11px] text-slate-500 leading-tight truncate">Sistem Presensi Kegiatan</p>
                </div>
            </a>

            {{-- Primary Sidebar Navigation --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Menu Utama</p>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <x-lucide-home class="w-4 h-4 shrink-0" />
                    <span>Beranda</span>
                </a>

                <a href="{{ route('events.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('events.index', 'events.ticket') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <x-lucide-calendar-days class="w-4 h-4 shrink-0" />
                    <span>Daftar Kegiatan</span>
                </a>

                @if (auth()->user()->isAdmin())
                    <p class="px-3.5 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Administrasi</p>

                    <a href="{{ route('events.manage') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-lucide-scan-line class="w-4 h-4 shrink-0" />
                        <span>Kelola &amp; Scan QR</span>
                    </a>

                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-lucide-users class="w-4 h-4 shrink-0" />
                        <span>Anggota &amp; Role</span>
                    </a>
                @else
                    <a href="{{ route('attendance.history') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('attendance.history') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-lucide-history class="w-4 h-4 shrink-0" />
                        <span>Riwayat Absen</span>
                    </a>
                @endif

                <p class="px-3.5 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Akun</p>
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-[#0B3964] text-white shadow-[0_4px_12px_-2px_rgba(11,57,100,0.3)]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <x-lucide-user-round class="w-4 h-4 shrink-0" />
                    <span>Profil Saya</span>
                </a>
            </nav>

            {{-- User Info Footer in Sidebar --}}
            <div class="p-3 border-t border-slate-200 bg-slate-50/80 space-y-2.5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-[#0B3964] text-white flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">
                            {{ auth()->user()->role->label() }}
                            {{ auth()->user()->komisariat ? '• ' . auth()->user()->komisariat->code : '' }}
                            {{ auth()->user()->division ? '• ' . auth()->user()->division->label() : '' }}
                        </p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-button type="submit" variant="outline" size="sm" class="w-full hover:text-rose-700 hover:border-rose-200 hover:bg-rose-50">
                        <x-lucide-log-out class="w-3.5 h-3.5" />
                        Keluar
                    </x-button>
                </form>
            </div>
        </aside>

        {{-- ================= MAIN AREA (Mobile + Desktop) ================= --}}
        <div class="flex-1 md:pl-64 lg:pl-72 flex flex-col min-h-dvh bg-slate-50">

            {{-- Mobile Top App Bar --}}
            <header class="md:hidden sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
                <div class="h-0.5 bg-[#0B3964]"></div>
                <div class="px-4 py-3 flex items-center justify-between gap-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Tegal" class="w-9 h-9 rounded-lg shrink-0">
                        <div class="min-w-0">
                            <h1 class="text-sm font-bold text-slate-900 leading-tight truncate">GenBI Korwil Tegal</h1>
                            <p class="text-[11px] text-slate-500 leading-tight truncate">
                                {{ auth()->user()->komisariat->name ?? 'Komisariat Wilayah Tegal' }}
                                {{ auth()->user()->division ? '• Divisi ' . auth()->user()->division->label() : '' }}
                            </p>
                        </div>
                    </a>

                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-semibold uppercase tracking-wide border
                        {{ auth()->user()->isAdmin() ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                        {{ auth()->user()->role->label() }}
                    </span>
                </div>
            </header>

            {{-- Desktop Top Header Bar --}}
            <header class="hidden md:flex sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200 px-6 lg:px-8 py-3.5 items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-slate-500">
                        {{ auth()->user()->komisariat->name ?? 'Komisariat Wilayah Tegal' }}
                        {{ auth()->user()->division ? '• Divisi ' . auth()->user()->division->label() : '' }}
                        • {{ now()->translatedFormat('l, d F Y') }}
                    </p>
                    <h2 class="text-base font-bold text-slate-900 truncate">@yield('page_heading', 'Presensi GenBI Korwil Tegal')</h2>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @if (request()->routeIs('users.index'))
                        @can('create', \App\Models\User::class)
                            <x-button @click="openUserModal = true" variant="primary" size="md">
                                <x-lucide-user-plus class="w-4 h-4" />
                                Tambah Anggota
                            </x-button>
                        @endcan
                    @else
                        @can('create', \App\Models\Event::class)
                            <x-button @click="openCreateModal = true" variant="primary" size="md">
                                <x-lucide-plus class="w-4 h-4" />
                                Buat Sesi Absensi
                            </x-button>
                        @endcan
                    @endif
                </div>
            </header>

            {{-- Content Container --}}
            <div class="flex-1 w-full max-w-6xl mx-auto px-4 md:px-6 lg:px-8 pt-4 md:pt-6 pb-28 md:pb-10 space-y-4 md:space-y-6">
                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="px-4 py-3 rounded-xl text-xs bg-rose-50 text-rose-800 border border-rose-200 space-y-1">
                        <p class="font-semibold flex items-center gap-1.5">
                            <x-lucide-alert-circle class="w-4 h-4 shrink-0" />
                            Periksa kembali isian Anda:
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Flash Notification --}}
                @if (session('success') || session('error') || session('info'))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                         class="px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between gap-2 border
                         {{ session('success') ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : '' }}
                         {{ session('error') ? 'bg-rose-50 text-rose-900 border-rose-200' : '' }}
                         {{ session('info') ? 'bg-sky-50 text-sky-900 border-sky-200' : '' }}">
                        <div class="flex items-center gap-2 min-w-0">
                            @if (session('success'))
                                <x-lucide-check-circle-2 class="w-4 h-4 text-emerald-600 shrink-0" />
                            @elseif (session('error'))
                                <x-lucide-alert-circle class="w-4 h-4 text-rose-600 shrink-0" />
                            @else
                                <x-lucide-info class="w-4 h-4 text-sky-600 shrink-0" />
                            @endif
                            <span class="truncate">{{ session('success') ?? session('error') ?? session('info') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-700 shrink-0">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>
                @endif

                <main class="space-y-4 md:space-y-6">
                    @yield('content')
                </main>
            </div>
        </div>

        {{-- Mobile Contextual FAB --}}
        @if (request()->routeIs('users.index'))
            @can('create', \App\Models\User::class)
                <button type="button"
                        @click="openUserModal = true"
                        aria-label="Tambah Anggota"
                        class="md:hidden fixed bottom-22 right-4 z-30 btn btn-fab h-11 px-4 rounded-full text-xs">
                    <x-lucide-user-plus class="w-4 h-4" />
                    <span>Tambah</span>
                </button>
            @endcan
        @elseif (request()->routeIs('dashboard', 'events.index', 'events.manage'))
            @can('create', \App\Models\Event::class)
                <button type="button"
                        @click="openCreateModal = true"
                        aria-label="Buat Sesi Absensi"
                        class="md:hidden fixed bottom-22 right-4 z-30 btn btn-fab h-11 px-4 rounded-full text-xs">
                    <x-lucide-plus class="w-4 h-4" />
                    <span>Buat Sesi</span>
                </button>
            @endcan
        @endif

        {{-- Floating Glass Mobile Bottom Navigation Dock --}}
        <div class="md:hidden fixed bottom-0 inset-x-0 z-40 px-3 pb-3 pb-safe pointer-events-none">
            <nav class="mobile-dock pointer-events-auto">
                <div class="grid {{ auth()->user()->isAdmin() ? 'grid-cols-5' : 'grid-cols-4' }} h-15 px-1">
                    <a href="{{ route('dashboard') }}"
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('dashboard') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                        <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('dashboard') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                            <x-lucide-home class="w-4 h-4" />
                        </span>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('events.index') }}"
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('events.index', 'events.ticket') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                        <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('events.index', 'events.ticket') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                            <x-lucide-calendar-days class="w-4 h-4" />
                        </span>
                        <span>Kegiatan</span>
                    </a>

                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('events.manage') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                            <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                                <x-lucide-scan-line class="w-4 h-4" />
                            </span>
                            <span>Kelola</span>
                        </a>

                        <a href="{{ route('users.index') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('users.*') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                            <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('users.*') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                                <x-lucide-users class="w-4 h-4" />
                            </span>
                            <span>Anggota</span>
                        </a>
                    @else
                        <a href="{{ route('attendance.history') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('attendance.history') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                            <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('attendance.history') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                                <x-lucide-history class="w-4 h-4" />
                            </span>
                            <span>Riwayat</span>
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}"
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('profile.*') ? 'text-[#0B3964]' : 'text-slate-400 hover:text-slate-600' }}">
                        <span class="px-3 py-1 rounded-full transition-all {{ request()->routeIs('profile.*') ? 'bg-[#0B3964] text-white shadow-xs' : '' }}">
                            <x-lucide-user-round class="w-4 h-4" />
                        </span>
                        <span>Profil</span>
                    </a>
                </div>
            </nav>
        </div>

        @stack('modals')
    </div>
    @stack('scripts')
</body>
</html>
