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
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Masuk - Absensi GenBI Tegal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-100 text-slate-900 md:flex md:items-center md:justify-center md:p-6">
    <div class="w-full min-h-dvh md:min-h-0 md:max-w-4xl bg-white md:rounded-2xl md:border md:border-slate-200 md:shadow-sm overflow-hidden flex flex-col md:grid md:grid-cols-12">

        {{-- Brand / Info Panel (Left on Desktop, Top on Mobile) --}}
        <div class="md:col-span-5 bg-slate-50 md:bg-[#0B3964] md:text-white border-b md:border-b-0 md:border-r border-slate-200 flex flex-col justify-between">
            <div class="h-1 bg-[#0B3964] md:hidden"></div>
            <div class="px-6 py-7 md:p-8 space-y-6">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/genbi-mark.svg') }}" alt="GenBI Korwil Tegal" class="w-11 h-11 rounded-xl shrink-0 border border-white/20">
                    <div>
                        <h1 class="text-base md:text-lg font-bold tracking-tight text-slate-900 md:text-white">Sistem Presensi GenBI</h1>
                        <p class="text-xs text-slate-500 md:text-blue-200 mt-0.5">Komisariat Wilayah Tegal</p>
                    </div>
                </div>

                <div class="hidden md:block space-y-3 pt-4 border-t border-white/15">
                    <p class="text-xs text-blue-100 leading-relaxed">
                        Portal absensi terpadu berbasis tiket QR untuk kegiatan tingkat Korwil Tegal maupun masing-masing Komisariat mitra Bank Indonesia.
                    </p>
                    <div class="grid grid-cols-2 gap-2 pt-2 text-[11px]">
                        <div class="bg-white/10 rounded-lg px-3 py-2 font-semibold">UIBN Tegal</div>
                        <div class="bg-white/10 rounded-lg px-3 py-2 font-semibold">UPS Tegal</div>
                        <div class="bg-white/10 rounded-lg px-3 py-2 font-semibold">UIN Pekalongan</div>
                        <div class="bg-white/10 rounded-lg px-3 py-2 font-semibold">UNIKAL</div>
                    </div>
                </div>
            </div>

            <div class="hidden md:block px-8 py-5 border-t border-white/15 text-[11px] text-blue-200">
                Generasi Baru Indonesia • Energi Untuk Negeri
            </div>
        </div>

        {{-- Form Panel --}}
        <div class="md:col-span-7 flex-1 flex flex-col justify-between">
            <main class="flex-1 px-6 py-6 md:p-8 flex flex-col justify-center">
                @yield('content')
            </main>

            <footer class="md:hidden px-6 py-4 border-t border-slate-100 text-center text-[11px] text-slate-400">
                Generasi Baru Indonesia • Korwil Tegal
            </footer>
        </div>
    </div>
</body>
</html>
