<!DOCTYPE html>
<html lang="id" class="h-full bg-[#00234A] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#002B5B">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="GenBI Absen">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Masuk - Absensi GenBI Tegal')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-dvh bi-guest-canvas text-slate-900 md:flex md:items-center md:justify-center md:p-6 relative overflow-x-hidden">
    {{-- Ambient Animated Glow Orbs --}}
    <div class="fixed -top-24 -left-24 w-80 md:w-96 h-80 md:h-96 rounded-full bg-[#0085E6]/30 blur-3xl pointer-events-none bi-orb"></div>
    <div class="fixed -bottom-24 -right-24 w-80 md:w-96 h-80 md:h-96 rounded-full bg-[#D4A634]/22 blur-3xl pointer-events-none bi-orb" style="animation-delay: -6s"></div>

    <div class="motion-enter relative z-10 w-full min-h-dvh md:min-h-0 md:max-w-4xl md:bg-white/95 md:backdrop-blur-xl md:rounded-3xl md:border md:border-white/30 md:shadow-[0_28px_70px_-15px_rgba(0,18,45,0.55)] overflow-hidden flex flex-col md:grid md:grid-cols-12">

        {{-- Brand / Info Header (Transparent on Mobile Backdrop, Split Card on Desktop) --}}
        <div class="md:col-span-5 md:bi-hero text-white flex flex-col justify-between relative overflow-hidden">
            <div class="hidden md:block h-1 bg-gradient-to-r from-[#D4A634] via-[#F2C94C] to-[#38BDF8]"></div>
            <div class="px-6 pt-8 pb-6 md:p-8 space-y-4 md:space-y-5 relative z-10 text-center md:text-left">
                <div class="flex flex-col items-center md:flex-row md:items-center gap-3 md:gap-3.5">
                    <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Korwil Tegal" class="w-14 h-14 rounded-2xl shrink-0 ring-2 ring-[#F2C94C]/45 shadow-[0_10px_24px_-6px_rgba(0,18,45,0.55)]">
                    <x-brand-wordmark variant="hero" />
                </div>

                <p class="text-xs text-sky-100/90 leading-relaxed max-w-xs mx-auto md:mx-0 md:max-w-none">
                    Portal presensi kegiatan offline (Tiket QR) &amp; online untuk anggota dan pengurus GenBI Korwil Tegal.
                </p>

                <div class="flex flex-wrap justify-center md:grid md:grid-cols-2 gap-1.5 md:gap-2 text-[10px] md:text-[11px]">
                    <span class="bg-white/12 backdrop-blur-xs border border-white/20 rounded-full md:rounded-xl px-2.5 md:px-3 py-1 md:py-2 font-semibold">UIBN Tegal</span>
                    <span class="bg-white/12 backdrop-blur-xs border border-white/20 rounded-full md:rounded-xl px-2.5 md:px-3 py-1 md:py-2 font-semibold">UPS Tegal</span>
                    <span class="bg-white/12 backdrop-blur-xs border border-white/20 rounded-full md:rounded-xl px-2.5 md:px-3 py-1 md:py-2 font-semibold">UIN Pekalongan</span>
                    <span class="bg-white/12 backdrop-blur-xs border border-white/20 rounded-full md:rounded-xl px-2.5 md:px-3 py-1 md:py-2 font-semibold">UNIKAL</span>
                </div>
            </div>

            <div class="hidden md:block px-8 py-5 border-t border-white/15 text-[11px] text-sky-200">
                Generasi Baru Indonesia • Energi Untuk Negeri
            </div>
        </div>

        {{-- Curved Mobile Bottom Sheet / Desktop Form Panel --}}
        <div class="md:col-span-7 flex-1 flex flex-col justify-between bg-white/95 backdrop-blur-xl md:bg-transparent rounded-t-[2rem] md:rounded-none shadow-[0_-14px_40px_rgba(0,18,45,0.28)] md:shadow-none border-t border-white/60 md:border-t-0">
            <div class="md:hidden pt-3 flex justify-center">
                <span class="w-10 h-1 rounded-full bg-slate-300/80"></span>
            </div>

            <main class="flex-1 px-6 pt-5 pb-6 md:p-8 flex flex-col justify-start md:justify-center">
                @yield('content')
            </main>

            <footer class="md:hidden px-6 py-4 border-t border-slate-100 text-center text-[11px] text-slate-400">
                Generasi Baru Indonesia • Korwil Tegal
            </footer>
        </div>
    </div>
</body>
</html>
