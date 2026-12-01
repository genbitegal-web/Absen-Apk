@extends('layouts.app')

@section('title', 'Kelola Anggota & Role - GENDIS')
@section('page_heading', 'Anggota & Hak Akses')

@section('content')
    @php
        $actor = auth()->user();
    @endphp

    <div class="flex md:hidden items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">Anggota &amp; Hak Akses</h2>
            <p class="text-xs text-slate-500">
                @if ($actor->isAdminKorwil())
                    Seluruh Komisariat &amp; Kementerian Korwil
                @elseif ($actor->isAdminKementerian())
                    {{ $actor->ministry?->label() }} • Korwil Tegal
                @elseif ($actor->isAdminKomisariat())
                    Khusus {{ $actor->komisariat->name ?? 'Komisariat' }}
                @else
                    Divisi {{ $actor->division?->label() }} • {{ $actor->komisariat->name ?? 'Komisariat' }}
                @endif
            </p>
        </div>
        <x-button @click="openUserModal = true" variant="primary" size="sm">
            <x-lucide-user-plus class="w-3.5 h-3.5" />
            Tambah
        </x-button>
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5">
        <div class="flex gap-2 md:w-80">
            <div class="relative flex-1">
                <x-lucide-search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau kode..."
                       class="w-full rounded-xl border border-slate-300 bg-white pl-8 pr-3 py-2 text-xs focus:outline-none focus:border-[#0B3964]">
            </div>
            <x-button type="submit" variant="dark" size="sm">
                Cari
            </x-button>
        </div>

        @if (! $actor->isAdminDivisi() && ! $actor->isAdminKementerian())
            <div class="segmented-bar no-scrollbar">
                <a href="{{ route('users.index', array_filter(['q' => $search])) }}"
                   class="segmented-item {{ $filterRole === '' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                    Semua
                </a>
                <a href="{{ route('users.index', array_filter(['q' => $search, 'role' => 'member'])) }}"
                   class="segmented-item {{ $filterRole === 'member' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                    Anggota
                </a>
                <a href="{{ route('users.index', array_filter(['q' => $search, 'role' => 'admin_divisi'])) }}"
                   class="segmented-item {{ $filterRole === 'admin_divisi' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                    Admin Divisi
                </a>
                <a href="{{ route('users.index', array_filter(['q' => $search, 'role' => 'admin_komisariat'])) }}"
                   class="segmented-item {{ $filterRole === 'admin_komisariat' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                    Admin Komsat
                </a>
                @if ($actor->isAdminKorwil())
                    <a href="{{ route('users.index', array_filter(['q' => $search, 'role' => 'admin_kementerian'])) }}"
                       class="segmented-item {{ $filterRole === 'admin_kementerian' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                        Admin Kementerian
                    </a>
                    <a href="{{ route('users.index', array_filter(['q' => $search, 'role' => 'admin_korwil'])) }}"
                       class="segmented-item {{ $filterRole === 'admin_korwil' ? 'segmented-item-active' : 'segmented-item-idle' }}">
                        Admin Korwil
                    </a>
                @endif
            </div>
        @endif
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
        @forelse ($users as $member)
            <div style="--motion-delay: {{ min($loop->index * 45, 360) }}ms"
                 class="motion-enter app-card p-4 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $member->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $member->email }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $member->komisariat->name ?? 'Pengurus Korwil' }}
                            @if ($member->division) • Divisi {{ $member->division->label() }} @endif
                            @if ($member->ministry) • {{ $member->ministry->label() }} @endif
                            @if ($member->member_code) • {{ $member->member_code }} @endif
                        </p>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase border
                        {{ $member->isAdminKorwil() ? 'bg-slate-900 text-white border-slate-900' : ($member->isAdminKementerian() ? 'bg-[#004B87]/12 text-[#003B73] border-[#004B87]/25' : ($member->isAdminKomisariat() ? 'bg-amber-50 text-amber-800 border-amber-200' : ($member->isAdminDivisi() ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-100 text-slate-700 border-slate-200'))) }}">
                        {{ $member->role->label() }}
                    </span>
                </div>

                @can('updateRole', $member)
                    <form action="{{ route('users.update-role', $member) }}" method="POST"
                          x-data="{ editRole: '{{ $member->role->value }}' }"
                          class="pt-2.5 border-t border-slate-100 space-y-2">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center gap-2">
                            <select name="role" x-model="editRole" class="flex-1 rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="member">Anggota Biasa</option>
                                <option value="admin_divisi">Admin Divisi</option>
                                <option value="admin_komisariat">Admin Komisariat</option>
                                @if ($actor->isAdminKorwil())
                                    <option value="admin_kementerian">Admin Kementerian</option>
                                    <option value="admin_korwil">Admin Korwil</option>
                                @endif
                            </select>
                            <x-button type="submit" variant="dark" size="xs" class="shrink-0">
                                Ubah
                            </x-button>
                        </div>

                        <div x-show="editRole === 'member' || editRole === 'admin_divisi'">
                            <select name="division" :required="editRole === 'admin_divisi'"
                                    class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="">-- Pilih Divisi Komisariat --</option>
                                @foreach (\App\Enums\Division::cases() as $div)
                                    <option value="{{ $div->value }}" @selected($member->division === $div)>
                                        Divisi {{ $div->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if ($actor->isAdminKorwil())
                            <div x-show="editRole === 'member' || editRole === 'admin_kementerian'">
                                <select name="ministry" :required="editRole === 'admin_kementerian'"
                                        class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <option value="">-- Kementerian Korwil (Opsional) --</option>
                                    @foreach (\App\Enums\KorwilMinistry::cases() as $min)
                                        <option value="{{ $min->value }}" @selected($member->ministry === $min)>
                                            {{ $min->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </form>
                @endcan
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl p-8 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                Belum ada data anggota yang sesuai.
            </div>
        @endforelse
    </div>

    {{ $users->links() }}
@endsection

@push('modals')
    <div x-show="openUserModal" x-cloak
         class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-slate-900/50 backdrop-blur-[1px] md:p-4">
        <div @click.outside="openUserModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full md:translate-y-0 md:scale-95 md:opacity-0"
             x-transition:enter-end="translate-y-0 md:scale-100 md:opacity-100"
             class="w-full max-w-md md:max-w-lg max-h-[88dvh] overflow-y-auto bg-white rounded-t-2xl md:rounded-2xl p-5 md:p-6 pb-8 shadow-2xl space-y-4">
            <div class="w-10 h-1 bg-slate-200 rounded-full mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Tambah Anggota Manual</h3>
                <button type="button" @click="openUserModal = false" class="text-slate-400 hover:text-slate-600">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('users.store') }}" method="POST"
                  x-data="{ role: 'member' }"
                  class="space-y-3 text-xs">
                @csrf

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Nama lengkap anggota"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" required placeholder="nama@domain.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                @if (! $actor->isAdminDivisi() && ! $actor->isAdminKementerian())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Role Pengguna</label>
                        <select name="role" x-model="role" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="member">Anggota Biasa</option>
                            <option value="admin_divisi">Admin Divisi</option>
                            <option value="admin_komisariat">Admin Komisariat</option>
                            @if ($actor->isAdminKorwil())
                                <option value="admin_kementerian">Admin Kementerian</option>
                                <option value="admin_korwil">Admin Korwil</option>
                            @endif
                        </select>
                    </div>

                    @if ($actor->isAdminKorwil())
                        <div x-show="role !== 'admin_korwil'">
                            <label class="block font-semibold text-slate-700 mb-1">
                                Komisariat Asal
                                <span x-show="role === 'admin_kementerian'" class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <select name="komisariat_id" :required="role !== 'admin_korwil' && role !== 'admin_kementerian'"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">-- Pilih Komisariat --</option>
                                @foreach ($komisariats as $kom)
                                    <option value="{{ $kom->id }}">{{ $kom->code }} — {{ $kom->university }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="bg-amber-50 border border-amber-200 text-amber-900 px-3 py-2 rounded-xl font-medium">
                            Komisariat otomatis: <strong>{{ $actor->komisariat->name }}</strong>
                        </div>
                    @endif

                    <div x-show="role === 'member' || role === 'admin_divisi'">
                        <label class="block font-semibold text-slate-700 mb-1">Divisi Komisariat</label>
                        <select name="division" :required="role === 'admin_divisi'"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach (\App\Enums\Division::cases() as $div)
                                <option value="{{ $div->value }}">{{ $div->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($actor->isAdminKorwil())
                        <div x-show="role === 'member' || role === 'admin_kementerian'">
                            <label class="block font-semibold text-slate-700 mb-1">
                                Kementerian Korwil
                                <span x-show="role === 'member'" class="text-slate-400 font-normal">(Opsional untuk pengurus Korwil)</span>
                            </label>
                            <select name="ministry" :required="role === 'admin_kementerian'"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">-- Pilih Kementerian --</option>
                                @foreach (\App\Enums\KorwilMinistry::cases() as $min)
                                    <option value="{{ $min->value }}">{{ $min->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                @elseif ($actor->isAdminKementerian())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Komisariat Asal</label>
                        <select name="komisariat_id" required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Komisariat --</option>
                            @foreach ($komisariats as $kom)
                                <option value="{{ $kom->id }}">{{ $kom->code }} — {{ $kom->university }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bg-[#EDF4FB] border border-[#004B87]/20 text-[#002B5B] px-3 py-2 rounded-xl font-medium">
                        Ditambahkan sebagai <strong>Anggota Biasa</strong> • <strong>{{ $actor->ministry?->label() }}</strong>
                    </div>
                @else
                    <div class="bg-slate-50 border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-medium">
                        Ditambahkan sebagai <strong>Anggota Biasa</strong> • Divisi <strong>{{ $actor->division?->label() }}</strong> ({{ $actor->komisariat->code }})
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Anggota</label>
                        <input type="text" name="member_code" placeholder="Opsional"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">No. WhatsApp</label>
                        <input type="text" name="phone" placeholder="08..."
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <x-button type="submit" variant="primary" size="lg" class="w-full">
                    <x-lucide-user-plus class="w-4 h-4" />
                    Simpan Anggota
                </x-button>
            </form>
        </div>
    </div>
@endpush
