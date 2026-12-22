<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('admin.home');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Nama pengguna wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = \App\Models\User::where('email', $credentials['username'])
            ->where('role', 'admin')
            ->first();

        if (!$user || !$user->password || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['login' => 'Nama pengguna atau kata sandi admin salah.'])
                ->onlyInput('username');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        log_activity('login', 'Admin', $user->id, 'Login admin sebagai ' . $user->email);

        return redirect()->intended(route('admin.home'));
    }

    public function logout(Request $request)
    {
        log_activity('logout', 'Admin', null, 'Admin logout');
        $request->session()->forget('admin_ok');
        if (auth()->check()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login')->with('status', 'Anda berhasil logout.');
    }
}
