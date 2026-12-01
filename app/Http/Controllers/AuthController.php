<?php

namespace App\Http\Controllers;

use App\Enums\Division;
use App\Enums\EventStatus;
use App\Enums\KorwilMinistry;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        $komisariats = Komisariat::where('is_active', true)->orderBy('name')->get();

        return view('auth.register', compact('komisariats'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'komisariat_id' => ['required', 'exists:komisariats,id'],
            'division' => ['nullable', Rule::enum(Division::class)],
            'ministry' => ['nullable', Rule::enum(KorwilMinistry::class)],
            'member_code' => ['nullable', 'string', 'max:30', 'unique:users,member_code'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'komisariat_id' => $validated['komisariat_id'],
            'division' => $validated['division'] ?? null,
            'ministry' => $validated['ministry'] ?? null,
            'member_code' => $validated['member_code'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => UserRole::Member,
            'password' => Hash::make($validated['password']),
        ]);

        Event::where('status', EventStatus::Open)
            ->where('mode', \App\Enums\EventMode::Offline->value)
            ->visibleTo($user)
            ->get()
            ->each(fn (Event $event) => $event->issueTicketFor($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Selamat datang di GENDIS — GenBI Korwil Tegal!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
