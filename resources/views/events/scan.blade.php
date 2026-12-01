@extends('layouts.app')

@section('title', 'Scan QR Peserta - ' . $event->title)
@section('page_heading', 'Pemindai QR Kehadiran')

@section('content')
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('events.manage') }}" class="text-xs font-semibold text-[#0B3964] inline-flex items-center gap-1">
            <x-lucide-arrow-left class="w-3.5 h-3.5" />
            Kembali ke Kelola
        </a>
        <x-button :href="route('events.recap', $event)" variant="outline" size="sm">
            <x-lucide-clipboard-list class="w-3.5 h-3.5" />
            Lihat Rekap
        </x-button>
    </div>

    <div x-data="qrScanner({
            scanUrl: '{{ route('events.scan.store', $event) }}',
            csrfToken: '{{ csrf_token() }}',
            initialHadir: {{ $hadirCount }}
         })"
         class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">

        {{-- Kolom Kiri: Kamera Scanner & Input Manual --}}
        <div class="lg:col-span-7 app-card p-4 md:p-5 space-y-3.5">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 inline-flex items-center gap-1.5">
                    <x-lucide-camera class="w-4 h-4 text-[#0B3964]" />
                    Kamera Pemindai QR
                </h3>
                <button type="button"
                        @click="toggleCamera()"
                        class="btn btn-sm"
                        :class="scanning ? 'btn-danger-soft' : 'btn-primary'">
                    <x-lucide-video class="w-3.5 h-3.5" x-show="!scanning" />
                    <x-lucide-video-off class="w-3.5 h-3.5" x-show="scanning" x-cloak />
                    <span x-text="scanning ? 'Matikan Kamera' : 'Aktifkan Kamera'"></span>
                </button>
            </div>

            <div id="qr-reader" class="w-full overflow-hidden rounded-xl bg-slate-900 min-h-[240px] md:min-h-[300px] flex items-center justify-center text-xs text-slate-400 px-4 text-center">
                <span x-show="!scanning">Tekan "Aktifkan Kamera" untuk mulai memindai QR anggota.</span>
            </div>

            <template x-if="feedback">
                <div class="p-3.5 rounded-xl text-xs font-medium border transition"
                     :class="feedback.ok ? (feedback.already ? 'bg-sky-50 border-sky-200 text-sky-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900') : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <p class="font-bold" x-text="feedback.message"></p>
                    <template x-if="feedback.member">
                        <p class="mt-0.5 text-[11px]" x-text="`${feedback.member.komisariat} • ${feedback.member.member_code} • ${feedback.time ?? ''}`"></p>
                    </template>
                </div>
            </template>

            <form @submit.prevent="submitToken(manualToken); manualToken = ''" class="pt-2 border-t border-slate-100 flex items-center gap-2">
                <input type="text" x-model="manualToken" placeholder="Atau tempel kode GBQR-..."
                       class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                <x-button type="submit" variant="dark" size="sm">
                    Cek QR
                </x-button>
            </form>
        </div>

        {{-- Kolom Kanan: Info Kegiatan + Riwayat Scan Terbaru --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="app-card p-4 md:p-5 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-md bg-slate-100 text-[#0B3964]">
                        @if ($event->level === \App\Enums\EventLevel::Korwil)
                            Korwil Tegal
                        @elseif ($event->level === \App\Enums\EventLevel::Divisi)
                            {{ $event->komisariat->name ?? 'Komisariat' }} • Divisi {{ $event->division?->label() }}
                        @else
                            {{ $event->komisariat->name ?? 'Komisariat' }}
                        @endif
                    </span>
                    <span class="text-[11px] font-semibold {{ $event->status === \App\Enums\EventStatus::Open ? 'text-emerald-700' : 'text-rose-600' }}">
                        Status: {{ $event->status->label() }}
                    </span>
                </div>
                <h2 class="text-sm md:text-base font-bold text-slate-900 pt-1">{{ $event->title }}</h2>
                <p class="text-xs text-slate-500 tabular-nums">
                    Hadir: <strong id="scan-hadir-count" class="text-slate-900">{{ $hadirCount }}</strong> / {{ $eligibleCount }} anggota
                </p>
            </div>

            <div class="app-card p-4 md:p-5 space-y-2.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Peserta Baru Saja Hadir</h3>
                <div class="divide-y divide-slate-100">
                    <template x-for="item in liveScans" :key="item.key">
                        <div class="py-2 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-bold text-slate-900" x-text="item.name"></p>
                                <p class="text-[11px] text-slate-500" x-text="item.komisariat"></p>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md tabular-nums" x-text="item.time"></span>
                        </div>
                    </template>

                    @forelse ($recentScans as $scan)
                        <div class="py-2 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-bold text-slate-900">{{ $scan->user->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $scan->user->komisariat->code ?? 'Korwil' }} • {{ $scan->method->label() }}</p>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md tabular-nums">
                                {{ $scan->checked_in_at?->format('H:i:s') }}
                            </span>
                        </div>
                    @empty
                        <p x-show="liveScans.length === 0" class="py-4 text-center text-xs text-slate-400">
                            Belum ada peserta yang dipindai.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('qrScanner', ({ scanUrl, csrfToken, initialHadir }) => ({
        scanner: null,
        scanning: false,
        busy: false,
        lastToken: null,
        manualToken: '',
        hadirCount: initialHadir,
        feedback: null,
        liveScans: [],

        async toggleCamera() {
            if (this.scanning) {
                await this.stopCamera();
            } else {
                await this.startCamera();
            }
        },

        async startCamera() {
            if (!window.Html5Qrcode) {
                this.feedback = { ok: false, message: 'Library pemindai QR belum termuat.' };
                return;
            }
            try {
                this.scanner = new window.Html5Qrcode('qr-reader');
                this.scanning = true;
                await this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        if (this.busy || decodedText === this.lastToken) return;
                        this.lastToken = decodedText;
                        this.submitToken(decodedText);
                        setTimeout(() => { this.lastToken = null; }, 2500);
                    }
                );
            } catch (err) {
                this.scanning = false;
                this.feedback = {
                    ok: false,
                    message: 'Tidak dapat mengakses kamera. Gunakan input kode QR manual di bawah atau izinkan akses kamera.'
                };
            }
        },

        async stopCamera() {
            if (this.scanner && this.scanning) {
                await this.scanner.stop().catch(() => {});
                this.scanner.clear();
            }
            this.scanning = false;
        },

        async submitToken(token) {
            if (!token || !token.trim() || this.busy) return;
            this.busy = true;
            try {
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ qr_token: token.trim() }),
                });
                const data = await res.json();
                this.feedback = {
                    ok: !!data.ok,
                    already: !!data.already_checked_in,
                    message: data.message ?? 'Terjadi kesalahan.',
                    member: data.member ?? null,
                    time: data.checked_in_at ?? '',
                };
                if (data.ok && !data.already_checked_in && data.member) {
                    this.hadirCount += 1;
                    const counterEl = document.getElementById('scan-hadir-count');
                    if (counterEl) counterEl.textContent = this.hadirCount;
                    this.liveScans.unshift({
                        key: Date.now() + Math.random(),
                        name: data.member.name,
                        komisariat: `${data.member.komisariat} • Scan QR`,
                        time: data.checked_in_at,
                    });
                }
            } catch (e) {
                this.feedback = { ok: false, message: 'Gagal terhubung ke server.' };
            } finally {
                this.busy = false;
            }
        }
    }));
});
</script>
@endpush
