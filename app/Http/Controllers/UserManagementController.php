<?php

namespace App\Http\Controllers;

use App\Enums\Division;
use App\Enums\EventStatus;
use App\Enums\KorwilMinistry;
use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $search = trim($request->string('q')->toString());
        $filterRole = $request->string('role')->toString();
        $filterDivision = $request->string('division')->toString();
        $filterMinistry = $request->string('ministry')->toString();
        $filterKomisariat = $request->integer('komisariat_id');

        $users = User::query()
            ->with('komisariat:id,code,name')
            ->when($actor->isAdminKomisariat(), function ($q) use ($actor) {
                $q->where('komisariat_id', $actor->komisariat_id)
                    ->whereNotIn('role', [UserRole::AdminKorwil->value, UserRole::AdminKementerian->value]);
            })
            ->when($actor->isAdminKementerian(), function ($q) use ($actor) {
                $q->where('ministry', $actor->ministry?->value)
                    ->where('role', UserRole::Member->value);
            })
            ->when($actor->isAdminDivisi(), function ($q) use ($actor) {
                $q->where('komisariat_id', $actor->komisariat_id)
                    ->where('division', $actor->division?->value)
                    ->where('role', UserRole::Member->value);
            })
            ->when(($actor->isAdminKorwil() || $actor->isAdminKementerian()) && $filterKomisariat > 0, fn ($q) => $q->where('komisariat_id', $filterKomisariat))
            ->when(in_array($filterRole, array_column(UserRole::cases(), 'value'), true), fn ($q) => $q->where('role', $filterRole))
            ->when(in_array($filterDivision, array_column(Division::cases(), 'value'), true), fn ($q) => $q->where('division', $filterDivision))
            ->when(in_array($filterMinistry, array_column(KorwilMinistry::cases(), 'value'), true), fn ($q) => $q->where('ministry', $filterMinistry))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN role = 'admin_korwil' THEN 0 WHEN role = 'admin_kementerian' THEN 1 WHEN role = 'admin_komisariat' THEN 2 WHEN role = 'admin_divisi' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $komisariats = ($actor->isAdminKorwil() || $actor->isAdminKementerian())
            ? Komisariat::where('is_active', true)->orderBy('name')->get()
            : Komisariat::where('id', $actor->komisariat_id)->get();

        return view('users.index', compact(
            'users',
            'komisariats',
            'search',
            'filterRole',
            'filterDivision',
            'filterMinistry',
            'filterKomisariat'
        ));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $division = ! empty($validated['division']) ? Division::from($validated['division']) : null;
        $ministry = ! empty($validated['ministry']) ? KorwilMinistry::from($validated['ministry']) : null;

        if ($actor->isAdminKomisariat()) {
            if (in_array($role, [UserRole::AdminKorwil, UserRole::AdminKementerian], true) || (int) $validated['komisariat_id'] !== $actor->komisariat_id) {
                abort(403, 'Admin Komisariat hanya dapat menambahkan pengguna di komisariatnya sendiri.');
            }
        }

        if ($actor->isAdminKementerian()) {
            if ($role !== UserRole::Member || $ministry !== $actor->ministry) {
                abort(403, 'Admin Kementerian hanya dapat menambahkan anggota biasa untuk kementeriannya sendiri.');
            }
        }

        if ($actor->isAdminDivisi()) {
            if ($role !== UserRole::Member
                || (int) $validated['komisariat_id'] !== $actor->komisariat_id
                || $division !== $actor->division) {
                abort(403, 'Admin Divisi hanya dapat menambahkan anggota biasa untuk divisinya sendiri.');
            }
        }

        $isKorwilWide = in_array($role, [UserRole::AdminKorwil, UserRole::AdminKementerian], true);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'komisariat_id' => $isKorwilWide ? ($validated['komisariat_id'] ?? null) : $validated['komisariat_id'],
            'division' => in_array($role, [UserRole::Member, UserRole::AdminDivisi], true) ? $division : null,
            'ministry' => in_array($role, [UserRole::Member, UserRole::AdminKementerian], true) ? $ministry : null,
            'member_code' => $validated['member_code'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        if ($role === UserRole::Member) {
            Event::where('status', EventStatus::Open)
                ->where('mode', \App\Enums\EventMode::Offline->value)
                ->visibleTo($user)
                ->get()
                ->each(fn (Event $event) => $event->issueTicketFor($user));
        }

        return redirect()
            ->route('users.index')
            ->with('success', "{$user->name} berhasil ditambahkan sebagai {$role->label()}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updateRole', $user);

        $actor = $request->user();
        $allowedRoles = $actor->isAdminKorwil()
            ? [
                UserRole::Member->value,
                UserRole::AdminDivisi->value,
                UserRole::AdminKomisariat->value,
                UserRole::AdminKementerian->value,
                UserRole::AdminKorwil->value,
            ]
            : [UserRole::Member->value, UserRole::AdminDivisi->value, UserRole::AdminKomisariat->value];

        $validated = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
            'komisariat_id' => ['nullable', 'exists:komisariats,id'],
            'division' => [
                Rule::requiredIf($request->input('role') === UserRole::AdminDivisi->value),
                'nullable',
                Rule::enum(Division::class),
            ],
            'ministry' => [
                Rule::requiredIf($request->input('role') === UserRole::AdminKementerian->value),
                'nullable',
                Rule::enum(KorwilMinistry::class),
            ],
        ]);

        $newRole = UserRole::from($validated['role']);
        $newDivision = ! empty($validated['division'])
            ? Division::from($validated['division'])
            : $user->division;
        $newMinistry = array_key_exists('ministry', $validated)
            ? (! empty($validated['ministry']) ? KorwilMinistry::from($validated['ministry']) : null)
            : $user->ministry;

        $isKorwilWide = in_array($newRole, [UserRole::AdminKorwil, UserRole::AdminKementerian], true);

        if (! $isKorwilWide && ! ($user->komisariat_id || ! empty($validated['komisariat_id']))) {
            return back()->with('error', 'Anggota atau Admin Komisariat/Divisi wajib memiliki komisariat.');
        }

        $user->update([
            'role' => $newRole,
            'komisariat_id' => $newRole === UserRole::AdminKorwil
                ? null
                : ($actor->isAdminKomisariat() ? $actor->komisariat_id : ($validated['komisariat_id'] ?? $user->komisariat_id)),
            'division' => in_array($newRole, [UserRole::Member, UserRole::AdminDivisi], true)
                ? $newDivision
                : null,
            'ministry' => in_array($newRole, [UserRole::Member, UserRole::AdminKementerian], true)
                ? $newMinistry
                : null,
        ]);

        if ($newRole === UserRole::Member) {
            Event::where('status', EventStatus::Open)
                ->where('mode', \App\Enums\EventMode::Offline->value)
                ->visibleTo($user)
                ->get()
                ->each(fn (Event $event) => $event->issueTicketFor($user));
        }

        return back()->with('success', "Role {$user->name} diubah menjadi {$newRole->label()}.");
    }
}
