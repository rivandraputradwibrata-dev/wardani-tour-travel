<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        if (!auth()->check()) {
            return redirect()->route('auth.login');
        }

        return view('auth.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,' . $user->id,
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ]);

        $user->fill($data)->save();

        return redirect()->route('user.profile')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function uploadPhoto(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.max'   => 'Ukuran file maksimal 2 MB.',
        ]);

        if ($user->profile_photo && Storage::exists('profile-photos/' . $user->profile_photo)) {
            Storage::delete('profile-photos/' . $user->profile_photo);
        }

        $path = $request->file('photo')->store('profile-photos', 'public');
        $user->update(['profile_photo' => basename($path)]);

        return redirect()->route('user.profile')
            ->with('success', 'Foto profil berhasil diunggah.');
    }

    public function deletePhoto(Request $request)
    {
        $user = auth()->user();

        if ($user->profile_photo && Storage::exists('profile-photos/' . $user->profile_photo)) {
            Storage::delete('profile-photos/' . $user->profile_photo);
        }
        $user->update(['profile_photo' => null]);

        return redirect()->route('user.profile')
            ->with('success', 'Foto profil dihapus.');
    }

    public function password(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', Password::min(6), 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi lama salah.',
            'password.confirmed'               => 'Kata sandi baru dan konfirmasinya tidak cocok.',
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('user.profile')
            ->with('success', 'Kata sandi berhasil diganti.');
    }
}
