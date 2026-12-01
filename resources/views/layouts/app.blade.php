<!DOCTYPE html>
<html lang="id" class="h-full bg-[#EDF3FA] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#004B87">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="GENDIS">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'GENDIS - Presensi GenBI Korwil Tegal')</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-dvh bi-app-canvas text-slate-900 selection:bg-sky-200">
    <div x-data="{ openCreateModal: false, openUserModal: false, attendModalEvent: null }"
         class="relative min-h-dvh flex flex-col md:flex-row">

        {{-- ================= DESKTOP SIDEBAR (Dominan Biru BI) ================= --}}
        <aside class="hidden md:flex md:w-64 lg:w-72 md:flex-col md:fixed md:inset-y-0 bg-gradient-to-b from-[#002B5B] via-[#003E78] to-[#00244C] text-white border-r border-[#002145] z-30 shadow-xl">
            <div class="h-1 bg-gradient-to-r from-[#D4A634] via-[#F2C94C] to-[#0085E6]"></div>

            {{-- Brand --}}
            <a href="{{ route('dashboard') }}" class="px-5 py-4 border-b border-white/10 flex items-center gap-3 hover:bg-white/5 transition">
                <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Tegal" class="w-10 h-10 rounded-xl shrink-0 ring-2 ring-[#F2C94C]/35 shadow-[0_6px_16px_-4px_rgba(0,18,45,0.5)]">
                <x-brand-wordmark variant="sidebar" />
            </a>

            {{-- Primary Sidebar Navigation --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto bi-dot-pattern">
                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-sky-200/70">Menu Utama</p>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                    <x-lucide-home class="w-4 h-4 shrink-0" />
                    <span>Beranda</span>
                </a>

                <a href="{{ route('events.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('events.index', 'events.ticket') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                    <x-lucide-calendar-days class="w-4 h-4 shrink-0" />
                    <span>Daftar Kegiatan</span>
                </a>

                @if (auth()->user()->isAdmin())
                    <p class="px-3.5 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-sky-200/70">Administrasi</p>

                    <a href="{{ route('events.manage') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                        <x-lucide-scan-line class="w-4 h-4 shrink-0" />
                        <span>Kelola &amp; Scan QR</span>
                    </a>

                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                        <x-lucide-users class="w-4 h-4 shrink-0" />
                        <span>Anggota &amp; Role</span>
                    </a>
                @else
                    <a href="{{ route('attendance.history') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('attendance.history') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                        <x-lucide-history class="w-4 h-4 shrink-0" />
                        <span>Riwayat Absen</span>
                    </a>
                @endif

                <p class="px-3.5 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-sky-200/70">Akun</p>
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-xs font-semibold transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-white text-[#003B73] shadow-[0_6px_16px_-4px_rgba(0,0,0,0.35)]' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}">
                    <x-lucide-user-round class="w-4 h-4 shrink-0" />
                    <span>Profil Saya</span>
                </a>
            </nav>

            {{-- User Info Footer in Sidebar --}}
            <div class="p-3.5 border-t border-white/10 bg-[#001F42]/60 space-y-2.5">
                <div class="flex items-center gap-2.5">
                    <x-user-avatar :user="auth()->user()" size="md" shape="rounded" class="ring-1 ring-white/25" />
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-sky-200 truncate">
                            {{ auth()->user()->role->label() }}
                            {{ auth()->user()->komisariat ? '• ' . auth()->user()->komisariat->code : '' }}
                            {{ auth()->user()->division ? '• ' . auth()->user()->division->label() : '' }}
                            {{ auth()->user()->ministry ? '• ' . auth()->user()->ministry->label() : '' }}
                        </p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full h-9 rounded-full text-xs font-semibold text-sky-100 hover:text-white bg-white/10 hover:bg-rose-500/85 border border-white/15 transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-[0.97]">
                        <x-lucide-log-out class="w-3.5 h-3.5" />
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- ================= MAIN AREA (Mobile + Desktop) ================= --}}
        <div class="flex-1 md:pl-64 lg:pl-72 flex flex-col min-h-dvh bi-app-canvas">

            {{-- Mobile Top App Bar (Dominan Biru BI) --}}
            <header class="md:hidden sticky top-0 z-30 bg-gradient-to-r from-[#002B5B] via-[#004B87] to-[#005CA8] text-white shadow-md">
                <div class="h-0.5 bg-gradient-to-r from-[#D4A634] via-[#F2C94C] to-[#38BDF8]"></div>
                <div class="px-4 py-3 flex items-center justify-between gap-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Tegal" class="w-9 h-9 rounded-xl shrink-0 ring-2 ring-[#F2C94C]/35">
                        @php
                            $mobileBrandSub = ($userKomisariatName = auth()->user()->komisariat->name ?? 'Komisariat Wilayah Tegal')
                                . (auth()->user()->division ? ' • Divisi ' . auth()->user()->division->label() : '')
                                . (auth()->user()->ministry ? ' • ' . auth()->user()->ministry->label() : '');
                        @endphp
                        <x-brand-wordmark variant="mobile" :subtitle="$mobileBrandSub" />
                    </a>

                    <a href="{{ route('profile.edit') }}"
                       aria-label="Foto profil {{ auth()->user()->name }}"
                       title="Profil Saya ({{ auth()->user()->role->label() }})"
                       class="shrink-0 relative inline-flex items-center justify-center rounded-full transition-transform active:scale-95">
                        <x-user-avatar :user="auth()->user()" size="md" shape="circle" class="ring-2 ring-[#F2C94C]/75 shadow-[0_4px_12px_rgba(0,18,45,0.4)]" />
                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-[#004B87]"></span>
                    </a>
                </div>
            </header>

            {{-- Desktop Top Header Bar --}}
            <header class="hidden md:flex sticky top-0 z-20 bg-white/85 backdrop-blur-md border-b border-[#004B87]/12 px-6 lg:px-8 py-3.5 items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-[#004B87]/75">
                        {{ auth()->user()->komisariat->name ?? 'Komisariat Wilayah Tegal' }}
                        {{ auth()->user()->division ? '• Divisi ' . auth()->user()->division->label() : '' }}
                        {{ auth()->user()->ministry ? '• ' . auth()->user()->ministry->label() : '' }}
                        • {{ now()->translatedFormat('l, d F Y') }}
                    </p>
                    <h2 class="text-lg font-extrabold tracking-tight bg-gradient-to-r from-[#002B5B] via-[#004B87] to-[#0072CE] bg-clip-text text-transparent truncate">@yield('page_heading', 'GENDIS • Presensi GenBI Tegal')</h2>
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
                @if ($errors->any())
                    <div class="motion-enter px-4 py-3 rounded-2xl text-xs bg-rose-50 text-rose-800 border border-rose-200 space-y-1 shadow-xs">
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

                @if (session('success') || session('error') || session('info'))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                         class="motion-enter px-4 py-3 rounded-2xl text-xs font-medium flex items-center justify-between gap-2 border shadow-xs
                         {{ session('success') ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : '' }}
                         {{ session('error') ? 'bg-rose-50 text-rose-900 border-rose-200' : '' }}
                         {{ session('info') ? 'bg-sky-50 text-[#003B73] border-sky-200' : '' }}">
                        <div class="flex items-center gap-2 min-w-0">
                            @if (session('success'))
                                <x-lucide-check-circle-2 class="w-4 h-4 text-emerald-600 shrink-0" />
                            @elseif (session('error'))
                                <x-lucide-alert-circle class="w-4 h-4 text-rose-600 shrink-0" />
                            @else
                                <x-lucide-info class="w-4 h-4 text-[#0066B2] shrink-0" />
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
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('dashboard') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                        <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
                            <x-lucide-home class="w-4 h-4" />
                        </span>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('events.index') }}"
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('events.index', 'events.ticket') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                        <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('events.index', 'events.ticket') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
                            <x-lucide-calendar-days class="w-4 h-4" />
                        </span>
                        <span>Kegiatan</span>
                    </a>

                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('events.manage') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                            <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('events.manage', 'events.recap', 'events.scan') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
                                <x-lucide-scan-line class="w-4 h-4" />
                            </span>
                            <span>Kelola</span>
                        </a>

                        <a href="{{ route('users.index') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('users.*') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                            <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
                                <x-lucide-users class="w-4 h-4" />
                            </span>
                            <span>Anggota</span>
                        </a>
                    @else
                        <a href="{{ route('attendance.history') }}"
                           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('attendance.history') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                            <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('attendance.history') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
                                <x-lucide-history class="w-4 h-4" />
                            </span>
                            <span>Riwayat</span>
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}"
                       class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition {{ request()->routeIs('profile.*') ? 'text-[#004B87]' : 'text-slate-400 hover:text-[#004B87]' }}">
                        <span class="px-3 py-1 rounded-full transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-[#004B87] to-[#0066B2] text-white shadow-[0_4px_10px_rgba(0,75,135,0.35)] scale-105' : '' }}">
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
