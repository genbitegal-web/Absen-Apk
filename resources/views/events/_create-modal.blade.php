@can('create', \App\Models\Event::class)
    @php
        $creator = auth()->user();
        $defaultLevel = $creator->isAdminKorwil()
            ? 'korwil'
            : ($creator->isAdminKementerian()
                ? 'kementerian'
                : ($creator->isAdminDivisi() ? 'divisi' : 'komisariat'));
    @endphp
    <div x-show="openCreateModal" x-cloak
         class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-slate-900/50 backdrop-blur-[1px] md:p-4">
        <div @click.outside="openCreateModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full md:translate-y-0 md:scale-95 md:opacity-0"
             x-transition:enter-end="translate-y-0 md:scale-100 md:opacity-100"
             class="w-full max-w-md md:max-w-lg max-h-[88dvh] overflow-y-auto bg-white rounded-t-2xl md:rounded-2xl p-5 md:p-6 pb-8 shadow-2xl space-y-4">
            <div class="w-10 h-1 bg-slate-200 rounded-full mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Buat Sesi Absensi Baru</h3>
                <button type="button" @click="openCreateModal = false" class="text-slate-400 hover:text-slate-600">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('events.store') }}" method="POST"
                  x-data="{ level: '{{ $defaultLevel }}', mode: 'offline', allKom: true }"
                  class="space-y-3.5 text-xs">
                @csrf

                {{-- Pilihan Mode Offline vs Online --}}
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Metode Pelaksanaan</label>
                    <input type="hidden" name="mode" :value="mode">
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-full bg-slate-100 border border-slate-200">
                        <button type="button" @click="mode = 'offline'"
                                :class="mode === 'offline' ? 'bg-white text-[#0B3964] shadow-xs ring-1 ring-slate-900/5' : 'text-slate-600'"
                                class="py-2 px-3 rounded-full font-semibold transition inline-flex items-center justify-center gap-1.5">
                            <x-lucide-qr-code class="w-3.5 h-3.5" />
                            Offline (Scan QR)
                        </button>
                        <button type="button" @click="mode = 'online'"
                                :class="mode === 'online' ? 'bg-white text-[#0B3964] shadow-xs ring-1 ring-slate-900/5' : 'text-slate-600'"
                                class="py-2 px-3 rounded-full font-semibold transition inline-flex items-center justify-center gap-1.5">
                            <x-lucide-video class="w-3.5 h-3.5" />
                            Online (Token)
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kegiatan</label>
                    <input type="text" name="title" required placeholder="Misal: Rapat Koordinasi / Webinar BI"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0B3964]">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <textarea name="description" rows="2" placeholder="Agenda atau catatan kegiatan..."
                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:border-[#0B3964]"></textarea>
                </div>

                @if ($creator->isAdminKorwil())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tingkat Kegiatan</label>
                        <select name="level" x-model="level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="korwil">Korwil Tegal (Lintas Komisariat)</option>
                            <option value="kementerian">Kementerian Korwil (Komunikasi / SDM / Keuangan)</option>
                            <option value="komisariat">Komisariat Tertentu</option>
                            <option value="divisi">Divisi Komisariat Tertentu</option>
                        </select>
                    </div>

                    <div x-show="level === 'korwil'" class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                        <input type="hidden" name="is_all_komisariats" value="0">
                        <label class="flex items-center gap-2 font-medium text-slate-700">
                            <input type="checkbox" name="is_all_komisariats" value="1" x-model="allKom" class="rounded text-[#0B3964]">
                            <span>Terbuka untuk seluruh komisariat</span>
                        </label>
                        <div x-show="!allKom" class="space-y-1.5 pt-1 border-t border-slate-200">
                            <p class="text-[11px] text-slate-500">Pilih komisariat peserta:</p>
                            @foreach ($komisariats as $kom)
                                <label class="flex items-center gap-2 text-slate-700">
                                    <input type="checkbox" name="target_komisariat_ids[]" value="{{ $kom->id }}" class="rounded text-[#0B3964]">
                                    <span>{{ $kom->code }} — {{ $kom->university }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="level === 'kementerian'" class="space-y-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kementerian Korwil Penyelenggara</label>
                            <select name="ministry" :required="level === 'kementerian'" :disabled="level !== 'kementerian'"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach (\App\Enums\KorwilMinistry::cases() as $min)
                                    <option value="{{ $min->value }}">{{ $min->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <p class="font-semibold text-slate-700">Cakupan Peserta</p>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_ministry_only" value="1" checked :disabled="level !== 'kementerian'" class="text-[#0B3964]">
                                <span>Khusus anggota kementerian tersebut</span>
                            </label>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_ministry_only" value="0" :disabled="level !== 'kementerian'" class="text-[#0B3964]">
                                <span>Terbuka untuk seluruh anggota Korwil</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="level === 'komisariat' || level === 'divisi'">
                        <label class="block font-semibold text-slate-700 mb-1">Pilih Komisariat</label>
                        <select name="komisariat_id" :disabled="level === 'korwil' || level === 'kementerian'"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($komisariats as $kom)
                                <option value="{{ $kom->id }}">{{ $kom->code }} — {{ $kom->university }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="level === 'divisi'" class="space-y-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Divisi Penyelenggara</label>
                            <select name="division" :disabled="level !== 'divisi'"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach (\App\Enums\Division::cases() as $div)
                                    <option value="{{ $div->value }}">{{ $div->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <p class="font-semibold text-slate-700">Cakupan Peserta</p>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="1" checked :disabled="level !== 'divisi'" class="text-[#0B3964]">
                                <span>Khusus anggota divisi tersebut</span>
                            </label>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="0" :disabled="level !== 'divisi'" class="text-[#0B3964]">
                                <span>Seluruh anggota satu komisariat</span>
                            </label>
                        </div>
                    </div>
                @elseif ($creator->isAdminKementerian())
                    <div class="bg-[#EDF4FB] border border-[#004B87]/20 text-[#002B5B] px-3 py-2.5 rounded-xl space-y-2">
                        <p class="font-medium">
                            Penyelenggara: <strong>{{ $creator->ministry?->label() }} (Korwil Tegal)</strong>
                        </p>
                        <div class="space-y-1.5 pt-2 border-t border-[#004B87]/15">
                            <p class="font-semibold text-slate-700">Siapa yang dapat mengikuti kegiatan ini?</p>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_ministry_only" value="1" checked class="text-[#0B3964]">
                                <span>Hanya anggota {{ $creator->ministry?->label() }}</span>
                            </label>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_ministry_only" value="0" class="text-[#0B3964]">
                                <span>Seluruh anggota GenBI Korwil Tegal</span>
                            </label>
                        </div>
                    </div>
                @elseif ($creator->isAdminKomisariat())
                    <div class="bg-amber-50 border border-amber-200 text-amber-900 px-3 py-2 rounded-xl font-medium">
                        Komisariat: <strong>{{ $creator->komisariat->name }}</strong>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tingkat Kegiatan</label>
                        <select name="level" x-model="level" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="komisariat">Kegiatan Umum Komisariat</option>
                            <option value="divisi">Kegiatan Divisi Tertentu</option>
                        </select>
                    </div>

                    <div x-show="level === 'divisi'" class="space-y-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Pilih Divisi</label>
                            <select name="division" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach (\App\Enums\Division::cases() as $div)
                                    <option value="{{ $div->value }}">{{ $div->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <p class="font-semibold text-slate-700">Cakupan Peserta</p>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="1" checked class="text-[#0B3964]">
                                <span>Khusus anggota divisi tersebut</span>
                            </label>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="0" class="text-[#0B3964]">
                                <span>Seluruh anggota {{ $creator->komisariat->code }}</span>
                            </label>
                        </div>
                    </div>
                @else
                    <div class="bg-slate-50 border border-slate-200 text-slate-800 px-3 py-2.5 rounded-xl space-y-2">
                        <p class="font-medium">
                            Penyelenggara: <strong>Divisi {{ $creator->division?->label() }} • {{ $creator->komisariat->name }}</strong>
                        </p>
                        <div class="space-y-1.5 pt-2 border-t border-slate-200">
                            <p class="font-semibold text-slate-700">Siapa yang dapat mengikuti kegiatan ini?</p>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="1" checked class="text-[#0B3964]">
                                <span>Hanya anggota Divisi {{ $creator->division?->label() }}</span>
                            </label>
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="radio" name="is_division_only" value="0" class="text-[#0B3964]">
                                <span>Seluruh anggota satu {{ $creator->komisariat->name }}</span>
                            </label>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Waktu Mulai</label>
                        <input type="datetime-local" name="starts_at" value="{{ now()->format('Y-m-d\TH:i') }}" required
                               class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Status Awal</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            <option value="open">Langsung Buka</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1" x-text="mode === 'online' ? 'Platform (Zoom / Google Meet)' : 'Lokasi Kegiatan'"></label>
                    <input type="text" name="location"
                           :placeholder="mode === 'online' ? 'Misal: Zoom Meeting / Google Meet' : 'Misal: Aula BI Tegal / Kampus'"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div x-show="mode === 'online'" class="space-y-3 bg-sky-50/70 p-3 rounded-xl border border-sky-200">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Link Meeting (Opsional)</label>
                        <input type="url" name="meeting_url" placeholder="https://zoom.us/j/... atau https://meet.google.com/..."
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <input type="hidden" name="require_proof" value="0">
                    <label class="flex items-center gap-2 font-medium text-slate-700">
                        <input type="checkbox" name="require_proof" value="1" class="rounded text-[#0B3964]">
                        <span>Wajibkan anggota unggah screenshot bukti hadir</span>
                    </label>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1"
                           x-text="mode === 'online' ? 'Kode Token Presensi (Kosongkan = Auto)' : 'Kode Token Cadangan (Opsional)'"></label>
                    <input type="text" name="token_code" maxlength="12" placeholder="Otomatis jika dikosongkan"
                           class="w-full uppercase font-mono rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <x-button type="submit" variant="primary" size="lg" class="w-full">
                    <x-lucide-check class="w-4 h-4" />
                    <span x-text="mode === 'online' ? 'Simpan Sesi Online' : 'Simpan & Terbitkan Tiket QR'"></span>
                </x-button>
            </form>
        </div>
    </div>
@endcan
