<div x-show="attendModalEvent !== null" x-cloak
     @click.self="attendModalEvent = null"
     @keydown.escape.window="attendModalEvent = null"
     class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-slate-900/50 backdrop-blur-[1px] md:p-4">
    <div x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="translate-y-full md:translate-y-0 md:scale-95 md:opacity-0"
         x-transition:enter-end="translate-y-0 md:scale-100 md:opacity-100"
         class="w-full max-w-md bg-white rounded-t-2xl md:rounded-2xl p-5 md:p-6 pb-8 shadow-2xl space-y-4 max-h-[88dvh] overflow-y-auto">
        <div class="w-10 h-1 bg-slate-200 rounded-full mx-auto md:hidden"></div>
        <div class="flex items-start justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900"
                    x-text="attendModalEvent?.isOnline ? 'Presensi Kegiatan Online' : 'Presensi via Token'"></h3>
                <p class="text-xs text-slate-500 mt-0.5" x-text="attendModalEvent?.title"></p>
            </div>
            <button type="button" @click="attendModalEvent = null" class="text-slate-400 hover:text-slate-600">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <form :action="`/events/${attendModalEvent?.id}/attend`" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
            @csrf

            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Kode Token dari Admin / Host</label>
                <input type="text" name="token_code" required maxlength="12" placeholder="CONTOH: ZOOM01"
                       class="w-full uppercase tracking-widest text-center text-lg font-mono font-bold rounded-xl border border-slate-300 py-2.5 focus:outline-none focus:border-[#0B3964]">
            </div>

            <div x-show="attendModalEvent?.isOnline">
                <label class="block font-semibold text-slate-700 mb-1">
                    Ringkasan Materi / Catatan Kehadiran <span class="text-rose-600">*</span>
                </label>
                <textarea name="notes" rows="3"
                          :required="!!attendModalEvent?.isOnline"
                          minlength="10"
                          placeholder="Tuliskan minimal 1–2 kalimat poin penting dari kegiatan online ini..."
                          class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:border-[#0B3964]"></textarea>
            </div>

            <div x-show="attendModalEvent?.isOnline">
                <label class="block font-semibold text-slate-700 mb-1">
                    Screenshot Bukti Hadir
                    <span x-show="attendModalEvent?.requireProof" class="text-rose-600">* (Wajib)</span>
                    <span x-show="!attendModalEvent?.requireProof" class="text-slate-400 font-normal">(Opsional, maks. 2MB)</span>
                </label>
                <input type="file" name="proof" accept="image/*"
                       :required="!!(attendModalEvent?.isOnline && attendModalEvent?.requireProof)"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0B3964] hover:file:bg-slate-200">
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                <x-lucide-check-circle-2 class="w-4 h-4" />
                Kirim Presensi
            </x-button>
        </form>
    </div>
</div>
