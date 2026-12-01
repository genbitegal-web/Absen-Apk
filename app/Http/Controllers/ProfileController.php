<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('komisariat');

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'member_code' => ['nullable', 'string', 'max:30', 'unique:users,member_code,' . $user->id],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'avatar.image' => 'Foto profil harus berupa gambar (JPG, PNG, atau WEBP).',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $avatarPath = $user->avatar_path;

        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::disk('local')->delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('avatars', 'local');
        } elseif ($request->boolean('remove_avatar') && $avatarPath) {
            Storage::disk('local')->delete($avatarPath);
            $avatarPath = null;
        }

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'member_code' => $validated['member_code'] ?? null,
            'avatar_path' => $avatarPath,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function showAvatar(User $user): StreamedResponse
    {
        abort_if(! $user->avatar_path || ! Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
