<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules;

class PasswordResetController extends Controller
{
    /** GET /akun/lupa-password */
    public function showResetRequest()
    {
        return view('auth.forgot-password');
    }

    /** POST /akun/lupa-password */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::loginEnabled()->where('email', $request->email)->first();

        if ($user) {
            $token = Password::createToken($user);
            $user->notify(new PasswordReset($token));
        }

        // Selalu tampilkan pesan sama (anti user-enumeration)
        return redirect()->route('password.request')
            ->with('success', 'Jika email tersebut terdaftar, link reset sudah dikirim ke inbox kamu.');
    }

    /** GET /akun/lupa-password/{token} */
    public function showReset(string $token)
    {
        $matched = null;
        foreach (\DB::table('password_reset_tokens')->get() as $rec) {
            if (Hash::check($token, $rec->token)) {
                $matched = $rec;
                break;
            }
        }

        if (!$matched) {
            return view('auth.forgot-password')
                ->withErrors(['email' => 'Link reset tidak valid atau sudah habis.'])
                ->with('error', 'Link reset tidak valid atau sudah habis. Silakan minta link baru.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $matched->email,
        ]);
    }

    /** POST /akun/lupa-password/{token} */
    public function reset(Request $request, string $token)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => ['required', 'string', Rules\Password::min(6), 'confirmed'],
        ], [
            'password.confirmed' => 'Password dan konfirmasi password tidak cocok.',
        ]);

        $record = null;
        foreach (\DB::table('password_reset_tokens')->get() as $rec) {
            if (Hash::check($token, $rec->token) && $rec->email === $request->email) {
                $record = $rec;
                break;
            }
        }

        if (!$record) {
            return back()->with('error', 'Link reset tidak valid atau sudah habis. Silakan minta link baru.');
        }

        $user = User::loginEnabled()->where('email', $request->email)->firstOrFail();
        $user->password = Hash::make($request->password);
        $user->save();

        \DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return redirect()->route('auth.login')
            ->with('success', 'Password berhasil diubah! Silakan login dengan password baru.');
    }
}
