<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventMode;
use App\Enums\EventStatus;
use App\Enums\KorwilMinistry;
use App\Http\Requests\StoreEventRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    /**
     * Daftar kegiatan yang relevan bagi user (Korwil + Komisariat asal).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filterLevel = $request->string('level')->toString();

        $events = Event::query()
            ->with([
                'komisariat:id,code,name',
                'targetKomisariats:id,code,name',
                'attendances' => fn ($q) => $q->where('user_id', $user->id),
                'tickets' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount('attendances')
            ->visibleTo($user)
            ->when(in_array($filterLevel, ['korwil', 'kementerian', 'komisariat', 'divisi'], true), function ($q) use ($filterLevel) {
                $q->where('level', $filterLevel);
            })
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('starts_at')
            ->paginate(10)
            ->withQueryString();

        $komisariats = $user->isAdminKorwil()
            ? Komisariat::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('events.index', compact('events', 'komisariats', 'filterLevel'));
    }

    /**
     * Menyimpan sesi absensi baru & otomatis membuat tiket QR unik per anggota.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        [$event, $ticketCount] = DB::transaction(function () use ($user, $validated) {
            $level = EventLevel::from($validated['level']);
            $mode = EventMode::from($validated['mode'] ?? EventMode::Offline->value);
            $isKorwil = $level === EventLevel::Korwil;
            $isKementerian = $level === EventLevel::Kementerian;
            $isDivisi = $level === EventLevel::Divisi;

            if ($user->isAdminKomisariat() && ($isKorwil || $isKementerian || (int) $validated['komisariat_id'] !== $user->komisariat_id)) {
                abort(403, 'Admin Komisariat hanya dapat membuat kegiatan untuk komisariatnya sendiri.');
            }

            if ($user->isAdminKementerian() && (! $isKementerian || ($validated['ministry'] ?? null) !== $user->ministry?->value)) {
                abort(403, 'Admin Kementerian hanya dapat membuat kegiatan untuk kementeriannya sendiri.');
            }

            if ($user->isAdminDivisi() && (! $isDivisi || (int) $validated['komisariat_id'] !== $user->komisariat_id || ($validated['division'] ?? null) !== $user->division?->value)) {
                abort(403, 'Admin Divisi hanya dapat membuat kegiatan untuk divisinya sendiri.');
            }

            $tokenCode = ! empty($validated['token_code'])
                ? Str::upper($validated['token_code'])
                : Str::upper(Str::random(6));

            $isAllKomisariats = $isKorwil ? (bool) ($validated['is_all_komisariats'] ?? false) : false;
            $isDivisionOnly = $isDivisi ? (bool) ($validated['is_division_only'] ?? false) : false;
            $isMinistryOnly = $isKementerian ? (bool) ($validated['is_ministry_only'] ?? false) : false;

            $event = Event::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'level' => $level,
                'mode' => $mode,
                'komisariat_id' => ($isKorwil || $isKementerian) ? null : $validated['komisariat_id'],
                'division' => $isDivisi ? Division::from($validated['division']) : null,
                'ministry' => $isKementerian ? KorwilMinistry::from($validated['ministry']) : null,
                'is_all_komisariats' => $isAllKomisariats,
                'is_division_only' => $isDivisionOnly,
                'is_ministry_only' => $isMinistryOnly,
                'require_proof' => $mode === EventMode::Online ? (bool) ($validated['require_proof'] ?? false) : false,
                'created_by' => $user->id,
                'location' => $validated['location'] ?? null,
                'meeting_url' => $mode === EventMode::Online ? ($validated['meeting_url'] ?? null) : null,
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'] ?? null,
                'token_code' => $tokenCode,
                'status' => EventStatus::from($validated['status']),
            ]);

            if ($isKorwil && ! $isAllKomisariats && ! empty($validated['target_komisariat_ids'])) {
                $event->targetKomisariats()->sync($validated['target_komisariat_ids']);
            }

            $ticketCount = $event->issueTicketsForEligibleMembers();

            return [$event, $ticketCount];
        });

        $message = $event->isOnline()
            ? "Kegiatan online \"{$event->title}\" dibuat. Kode Token: {$event->token_code}"
            : "Kegiatan \"{$event->title}\" dibuat! {$ticketCount} tiket QR anggota diterbitkan.";

        return redirect()
            ->route('events.manage')
            ->with('success', $message);
    }

    /**
     * Halaman Tiket QR Pribadi Anggota untuk di-scan oleh Admin di lokasi kegiatan.
     */
    public function showTicket(Request $request, Event $event): View|RedirectResponse
    {
        $user = $request->user()->load('komisariat');
        abort_if($user->isAdmin(), 403, 'Admin tidak memerlukan tiket presensi pribadi.');
        Gate::authorize('view', $event);

        if ($event->isOnline()) {
            return redirect()
                ->route('events.index')
                ->with('info', 'Kegiatan ini berlangsung online. Silakan gunakan tombol Isi Presensi Online.');
        }

        $event->load(['komisariat:id,code,name']);

        $ticket = $event->issueTicketFor($user);
        $attendance = Attendance::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        $qrSvg = $ticket->toQrSvg(220);

        return view('events.ticket', compact('event', 'user', 'ticket', 'attendance', 'qrSvg'));
    }

    /**
     * Halaman Scanner Kamera QR khusus Admin di lokasi kegiatan.
     */
    public function showScanner(Event $event): View|RedirectResponse
    {
        Gate::authorize('recordManualAttendance', $event);

        if ($event->isOnline()) {
            return redirect()
                ->route('events.recap', $event)
                ->with('info', 'Kegiatan online menggunakan Token & Bukti Kehadiran, bukan Scan QR.');
        }

        $event->load(['komisariat:id,code,name']);
        $recentScans = Attendance::query()
            ->with(['user.komisariat:id,code,name'])
            ->where('event_id', $event->id)
            ->orderByDesc('checked_in_at')
            ->limit(10)
            ->get();

        $eligibleCount = $event->eligibleUsersQuery()->count();
        $hadirCount = Attendance::where('event_id', $event->id)
            ->where('status', AttendanceStatus::Hadir)
            ->count();

        return view('events.scan', compact('event', 'recentScans', 'eligibleCount', 'hadirCount'));
    }

    /**
     * Endpoint pemrosesan hasil Scan QR Anggota oleh Admin.
     */
    public function scanQr(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('recordManualAttendance', $event);

        if ($event->status !== EventStatus::Open) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi absensi sedang ditutup. Buka sesi terlebih dahulu sebelum memindai QR.',
            ], 422);
        }

        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:64'],
        ]);

        $ticket = EventTicket::with(['user.komisariat:id,code,name'])
            ->where('event_id', $event->id)
            ->where('qr_token', trim($validated['qr_token']))
            ->first();

        if (! $ticket) {
            return response()->json([
                'ok' => false,
                'message' => 'QR Code tidak valid atau bukan tiket untuk kegiatan ini.',
            ], 404);
        }

        $member = $ticket->user;

        if (! $request->user()->can('recordManualAttendance', [$event, $member])) {
            return response()->json([
                'ok' => false,
                'message' => 'Anggota ini tidak termasuk dalam cakupan komisariat yang Anda kelola.',
            ], 403);
        }

        if (! $event->isAccessibleForAttendanceBy($member)) {
            return response()->json([
                'ok' => false,
                'message' => 'Anggota ini tidak terdaftar dalam target komisariat kegiatan.',
            ], 422);
        }

        $existing = Attendance::where('event_id', $event->id)
            ->where('user_id', $member->id)
            ->first();

        if ($existing) {
            return response()->json([
                'ok' => true,
                'already_checked_in' => true,
                'message' => "{$member->name} sudah tercatat {$existing->status->label()} sebelumnya.",
                'member' => [
                    'name' => $member->name,
                    'member_code' => $member->member_code ?? '-',
                    'komisariat' => $member->komisariat->code ?? 'Korwil',
                ],
                'checked_in_at' => $existing->checked_in_at?->format('H:i:s'),
            ]);
        }

        $attendance = DB::transaction(function () use ($event, $member, $ticket, $request) {
            $attendance = Attendance::create([
                'event_id' => $event->id,
                'user_id' => $member->id,
                'status' => AttendanceStatus::Hadir,
                'method' => AttendanceMethod::Qr,
                'checked_in_at' => now(),
                'recorded_by' => $request->user()->id,
            ]);

            $ticket->update(['used_at' => now()]);

            return $attendance;
        });

        return response()->json([
            'ok' => true,
            'already_checked_in' => false,
            'message' => "Berhasil! {$member->name} tercatat hadir.",
            'member' => [
                'name' => $member->name,
                'member_code' => $member->member_code ?? '-',
                'komisariat' => $member->komisariat->code ?? 'Korwil',
            ],
            'checked_in_at' => $attendance->checked_in_at->format('H:i:s'),
        ]);
    }

    /**
     * Mencatat presensi fallback (token) atau input manual oleh Admin.
     */
    public function recordAttendance(Request $request, Event $event): RedirectResponse
    {
        $actor = $request->user();

        if ($request->filled('user_id') && $request->integer('user_id') !== $actor->id) {
            $validated = $request->validate([
                'user_id' => ['required', 'exists:users,id'],
                'status' => ['required', Rule::enum(AttendanceStatus::class)],
                'notes' => ['nullable', 'string', 'max:255'],
            ]);

            $targetMember = User::findOrFail($validated['user_id']);
            Gate::authorize('recordManualAttendance', [$event, $targetMember]);

            Attendance::updateOrCreate(
                ['event_id' => $event->id, 'user_id' => $targetMember->id],
                [
                    'status' => AttendanceStatus::from($validated['status']),
                    'method' => AttendanceMethod::Manual,
                    'checked_in_at' => now(),
                    'recorded_by' => $actor->id,
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            return back()->with('success', "Presensi {$targetMember->name} berhasil diperbarui.");
        }

        abort_if($actor->isAdmin(), 403, 'Admin tidak melakukan presensi mandiri.');

        if (! $event->isAccessibleForAttendanceBy($actor)) {
            return back()->with('error', 'Sesi absensi ditutup atau tidak termasuk dalam cakupan komisariat Anda.');
        }

        $rules = [
            'token_code' => ['required', 'string', 'max:12'],
            'notes' => $event->isOnline()
                ? ['required', 'string', 'min:10', 'max:500']
                : ['nullable', 'string', 'max:255'],
            'proof' => [
                $event->isOnline() && $event->require_proof ? 'required' : 'nullable',
                'image',
                'max:2048',
            ],
        ];

        $validated = $request->validate($rules, [
            'notes.required' => 'Ringkasan materi / catatan kehadiran wajib diisi untuk kegiatan online.',
            'notes.min' => 'Ringkasan materi minimal 10 karakter.',
            'proof.required' => 'Screenshot bukti kehadiran wajib diunggah untuk kegiatan ini.',
            'proof.image' => 'Bukti kehadiran harus berupa file gambar (JPG, PNG, atau WEBP).',
        ]);

        if (Str::upper(trim($validated['token_code'])) !== Str::upper((string) $event->token_code)) {
            return back()->with('error', 'Kode token kegiatan tidak sesuai.');
        }

        $alreadyAttended = Attendance::where('event_id', $event->id)
            ->where('user_id', $actor->id)
            ->exists();

        if ($alreadyAttended) {
            return back()->with('info', 'Anda sudah tercatat hadir pada kegiatan ini.');
        }

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('attendance-proofs', 'local')
            : null;

        Attendance::create([
            'event_id' => $event->id,
            'user_id' => $actor->id,
            'status' => AttendanceStatus::Hadir,
            'method' => AttendanceMethod::Token,
            'checked_in_at' => now(),
            'recorded_by' => $actor->id,
            'notes' => $validated['notes'] ?? null,
            'proof_path' => $proofPath,
        ]);

        return back()->with('success', 'Presensi berhasil dicatat! Terima kasih telah hadir.');
    }

    /**
     * Mengacak ulang kode token kegiatan online oleh Admin.
     */
    public function refreshToken(Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        do {
            $newToken = Str::upper(Str::random(6));
        } while (Event::where('token_code', $newToken)->exists());

        $event->update(['token_code' => $newToken]);

        return back()->with('success', "Kode token presensi diperbarui menjadi: {$newToken}");
    }

    /**
     * Menampilkan screenshot bukti kehadiran online khusus Admin yang berhak melihat rekap.
     */
    public function showProof(Attendance $attendance): StreamedResponse
    {
        Gate::authorize('viewRecap', $attendance->event);

        abort_if(! $attendance->proof_path || ! Storage::disk('local')->exists($attendance->proof_path), 404);

        return Storage::disk('local')->response($attendance->proof_path);
    }

    /**
     * Halaman Kelola & Rekap untuk Admin Korwil & Admin Komisariat.
     */
    public function manage(Request $request): View
    {
        $user = $request->user();

        $events = Event::query()
            ->with(['komisariat:id,code,name'])
            ->withCount([
                'attendances',
                'tickets',
                'attendances as hadir_count' => fn ($q) => $q->where('status', AttendanceStatus::Hadir),
            ])
            ->manageableBy($user)
            ->orderByDesc('starts_at')
            ->paginate(10);

        $komisariats = $user->isAdminKorwil()
            ? Komisariat::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('events.manage', compact('events', 'komisariats'));
    }

    /**
     * Detail rekap peserta dan input presensi manual.
     */
    public function recap(Event $event): View
    {
        Gate::authorize('viewRecap', $event);

        $event->load([
            'komisariat:id,code,name',
            'targetKomisariats:id,code,name',
            'attendances.user.komisariat',
        ]);

        $eligibleMembers = $event->eligibleUsersQuery()
            ->with('komisariat:id,code,name')
            ->orderBy('name')
            ->get();

        $attendanceMap = $event->attendances->keyBy('user_id');

        return view('events.recap', compact('event', 'eligibleMembers', 'attendanceMap'));
    }

    /**
     * Mengubah status buka/tutup sesi absensi.
     */
    public function toggleStatus(Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $nextStatus = $event->status === EventStatus::Open
            ? EventStatus::Closed
            : EventStatus::Open;

        $event->update(['status' => $nextStatus]);

        return back()->with('success', "Status sesi diubah menjadi {$nextStatus->label()}.");
    }

    /**
     * Ekspor rekap kehadiran kegiatan ke CSV.
     */
    public function exportCsv(Event $event): StreamedResponse
    {
        Gate::authorize('viewRecap', $event);

        $event->load(['attendances.user.komisariat']);
        $filename = 'rekap-' . Str::slug($event->title) . '.csv';

        return response()->streamDownload(function () use ($event) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nama', 'Kode Anggota', 'Komisariat', 'Status', 'Metode', 'Waktu Absen', 'Catatan']);

            foreach ($event->attendances as $attendance) {
                fputcsv($handle, [
                    $attendance->user->name,
                    $attendance->user->member_code ?? '-',
                    $attendance->user->komisariat->name ?? 'Korwil',
                    $attendance->status->label(),
                    $attendance->method->label(),
                    $attendance->checked_in_at?->format('Y-m-d H:i:s') ?? '-',
                    $attendance->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
