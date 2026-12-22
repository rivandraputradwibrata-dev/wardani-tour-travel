<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // ── LOGIN ──────────────────────────────────────────────────────────────────

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }
        // Pre-fill email from remember_email cookie (set when login with remember=1)
        $rememberEmail = \Illuminate\Support\Facades\Cookie::get('remember_email');
        return view('auth.login', ['rememberEmail' => $rememberEmail]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|string',
            'password' => 'required',
        ]);

        $user = \App\Models\User::where('email', $credentials['email'])->first();

        if (!$user || !$user->canLogIn() || !Hash::check($credentials['password'], $user->password)) {
            if ($user && $user->canLogIn() && $user->provider && !$user->email_verified_at) {
                return back()
                    ->withErrors(['email' => 'Akun ini memakai Google. Login dengan tombol Google di bawah, atau set kata sandi di profil.'])
                    ->onlyInput('email');
            }
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        // Admin dan user Google OAuth skip verifikasi
        if (!$user->isStaff() && !$user->provider && !$user->hasVerifiedEmail()) {
            // Simpan password yang baru divalidasi ke session → halaman kode auto-login
            // setelah kode OTP divalidasi, tanpa user perlu input ulang password.
            session([
                'pending_verification' => [
                    'user_id'  => $user->id,
                    'password' => $credentials['password'],
                    'remember' => $request->boolean('remember'),
                ],
            ]);
            return redirect()->route('verification.code.page')
                ->with('error', 'Email kamu belum diverifikasi. Masukkan kode 6 digit yang dikirim ke ' . $credentials['email'] . ' untuk melanjutkan.');
        }

        $remember = $request->boolean('remember');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        log_activity('login', 'User', $user->id,
            'Login sebagai ' . $user->email . ' (' . $user->role . ')');

        $redirect = $this->redirectAfterAuth();

        if ($remember) {
            $redirect->cookie('remember_email', $user->email, 60 * 24 * 30); // 30 hari
        } else {
            $redirect->cookie('remember_email', '', 0); // hapus
        }

        return $redirect;
    }

    // ── REGISTER ───────────────────────────────────────────────────────────────

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150',
            'password' => ['required', 'string', Password::min(6), 'confirmed'],
        ], [
            'password.confirmed' => 'Password dan konfirmasi password tidak cocok.',
        ]);

        // Cek email existing.
        // Akun Google yang sudah ada TIDAK boleh langsung diberi kata sandi: tanpa
        // verifikasi kode email, siapa pun yang tahu email orang lain bisa mendaftar
        // dengan email itu, menimpa kata sandinya, lalu masuk sebagai pemilik akun.
        $existing = \App\Models\User::where('email', $data['email'])->first();

        if ($existing && $existing->canLogIn() && $existing->provider) {
            // Kirim kode ke email pemilik. Kata sandi baru baru disimpan setelah
            // kode terbukti valid (lihat verifyWithCode()).
            $code = $this->generateVerificationCode($existing);

            $existing->emailVerifications()->whereNull('verified_at')->delete();
            $existing->emailVerifications()->create([
                'code'       => $code,
                'expires_at' => now()->addMinutes(10),
            ]);
            $sent = $this->sendVerificationEmail($existing, $code);

            session([
                'pending_verification' => [
                    'user_id'      => $existing->id,
                    'password'     => $data['password'],
                    'set_password' => true,
                ],
            ]);

            log_activity('verify_email_sent', 'User', $existing->id,
                'Kode verifikasi untuk set kata sandi dikirim ke ' . $existing->email, false);

            $redirect = redirect()->route('verification.code.page');

            return $sent
                ? $redirect->with('success', 'Email ini sudah terdaftar via Google. Masukkan kode 6 digit yang kami kirim ke ' . $data['email'] . ' untuk mengatur kata sandi.')
                : $redirect->with('error', 'Kode verifikasi gagal dikirim ke ' . $data['email'] . '. Coba "Kirim Ulang Kode" atau hubungi admin.');
        }

        if ($existing) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.']);
        }

        $user = \App\Models\User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'user',
        ]);

        // Kirim OTP ke email user baru
        $code = $this->generateVerificationCode($user);
        $user->emailVerifications()->whereNull('verified_at')->delete();
        $user->emailVerifications()->create([
            'code'       => $code,
            'expires_at' => now()->addMinutes(10),
        ]);
        $sent = $this->sendVerificationEmail($user, $code);

        // Auto-login user baru supaya ia bisa langsung masuk halaman kode
        // (halaman kode butuh user login). Setelah kode divalidasi, otomatis masuk.
        Auth::login($user);
        $request->session()->regenerate();
        session(['pending_verification' => ['user_id' => $user->id, 'auto' => true]]);

        $redirect = redirect()->route('verification.code.page');

        return $sent
            ? $redirect->with('success', 'Akun dibuat! Masukkan kode 6 digit yang kami kirim ke ' . $data['email'] . ' untuk mengaktifkan akunmu.')
            : $redirect->with('error', 'Akun dibuat, tetapi kode verifikasi gagal dikirim ke ' . $data['email'] . '. Klik "Kirim Ulang Kode" atau hubungi admin.');
    }

    // ── SET PASSWORD (untuk akun Google) ────────────────────────────────────

    public function showSetPassword()
    {
        $user = auth()->user();

        if (!$user || !$user->canLogIn()) {
            return redirect()->route('auth.login');
        }
        if (!$user->provider) {
            return redirect()->route('user.profile');
        }

        return view('auth.set-password', ['user' => $user]);
    }

    public function setPassword(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'password' => ['required', 'string', Password::min(6), 'confirmed'],
        ], [
            'password.confirmed' => 'Password dan konfirmasi password tidak cocok.',
        ]);

        $user->password = Hash::make($data['password']);
        $user->save();

        return redirect()->route('user.profile')
            ->with('success', 'Kata sandi berhasil di-set. Kamu sekarang bisa login via email atau Google.');
    }

    // ── VERIFICATION ───────────────────────────────────────────────────────────

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = \App\Models\User::findOrFail($id);

        if (!$user->canLogIn() || !$request->hasValidSignature() || sha1($user->email) !== $hash) {
            return redirect()->route('auth.login')
                ->with('error', 'Link verifikasi tidak valid atau sudah expired.');
        }

        $user->forceFill(['email_verified_at' => \Illuminate\Support\Facades\Date::now()])->save();
        Auth::login($user);

        return redirect()->route('user.dashboard')
            ->with('success', 'Email berhasil diverifikasi! Selamat datang, ' . $user->name . '.');
    }

    public function resendVerification(Request $request)
    {
        // Bisa dipanggil oleh user login maupun tamu (yang punya pending_verification).
        // Alur daftar-ulang akun Google: target selalu user dari session pending,
        // bukan user yang kebetulan sedang login di browser ini.
        $pending = session('pending_verification');
        $user = !empty($pending['set_password'])
            ? \App\Models\User::find($pending['user_id'])
            : (Auth::check()
                ? Auth::user()
                : \App\Models\User::find(session('pending_verification.user_id')));

        if (!$user || !$user->canLogIn()) {
            return redirect()->route('auth.login');
        }

        $code = $this->generateVerificationCode($user);
        $expiresAt = now()->addMinutes(10);

        $user->emailVerifications()->whereNull('verified_at')->delete();
        $user->emailVerifications()->create([
            'code'       => $code,
            'expires_at' => $expiresAt,
        ]);

        $sent = $this->sendVerificationEmail($user, $code);

        log_activity('resend_verify_email', 'User', $user->id,
            'Kode verifikasi email dikirim ulang ke ' . $user->email);

        $redirect = redirect()->route('verification.code.page');

        return $sent
            ? $redirect->with('success', 'Kode baru dikirim ke ' . $user->email . '. Masa berlaku 10 menit.')
            : $redirect->with('error', 'Kode baru dibuat, tetapi gagal dikirim ke ' . $user->email . '. Coba lagi sebentar atau hubungi admin.');
    }

    public function showCodePage(Request $request)
    {
        // Halaman kode bisa dilihat oleh user yang baru daftar (sudah auto-login)
        // maupun user yang login-nya ditolak karena email belum verifikasi (tamu).
        $pending = session('pending_verification');
        $user = null;

        if (!empty($pending['set_password'])) {
            // Daftar-ulang dengan email akun Google: verifikasi untuk akun dari
            // session pending, walaupun browser ini sedang login sebagai user lain.
            $user = \App\Models\User::find($pending['user_id']);
        } elseif (Auth::check()) {
            $user = Auth::user();
            if ($user->hasVerifiedEmail() && empty($pending['auto'])) {
                return redirect()->route('user.profile');
            }
        } elseif ($pending && $pending['user_id']) {
            $user = \App\Models\User::find($pending['user_id']);
        }

        if (!$user || !$user->canLogIn()) {
            return redirect()->route('auth.login')
                ->with('error', 'Silakan login dulu untuk melakukan verifikasi email.');
        }

        // hasPassword = true → user sudah teridentifikasi (sudah login atau pending punya password) → tak perlu input ulang.
        // false → user masih tamu, wajib input password sekali untuk auto-login setelah kode valid.
        $hasPassword = Auth::check()
            || (isset($pending['password']) && $pending['password'] !== null);

        return view('auth.verify-code', [
            'user'          => $user,
            'pending'       => $pending,
            'hasPassword'   => $hasPassword,
        ]);
    }

    public function verifyWithCode(Request $request)
    {
        // Kode wajib; password opsional (hanya dipakai untuk auto-login saat user masih tamu).
        $rules = ['code' => ['required', 'string', 'size:6']];
        $pending = session('pending_verification');
        if (!Auth::check() && !$pending) {
            $rules['password'] = ['required', 'string'];
        }
        $data = $request->validate($rules);

        $user = !empty($pending['set_password'])
            ? \App\Models\User::find($pending['user_id'])
            : (Auth::check() ? Auth::user() : ($pending ? \App\Models\User::find($pending['user_id']) : null));

        if (!$user || !$user->canLogIn()) {
            return redirect()->route('auth.login');
        }

        $verification = $user->emailVerifications()
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (!$verification || $verification->isExpired()) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'Kode tidak valid atau sudah kedaluwarsa. Klik "Kirim Ulang Kode".']);
        }

        if ($verification->code !== $data['code']) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'Kode salah. Coba lagi.']);
        }

        $verification->verified_at = now();
        $verification->save();
        $user->forceFill(['email_verified_at' => now()])->save();

        // Pendaftaran dengan email akun Google: kata sandi baru hanya disimpan
        // setelah kode di email terbukti valid.
        if (!empty($pending['set_password']) && !empty($pending['password'])) {
            $user->password = Hash::make($pending['password']);
            $user->save();

            log_activity('set_password', 'User', $user->id,
                'Kata sandi di-set via verifikasi kode email ' . $user->email);
        }

        log_activity('verify_email_code', 'User', $user->id,
            'Email ' . $user->email . ' diverifikasi via kode');

        // Login user setelah kode valid.
        // Auth::login() selalu dipanggil — baik user sudah login (dari register auto-login)
        // maupun masih tamu — supaya session refresh dan email_verified_at ter-load fresh.
        if (Auth::check() && Auth::id() === $user->id) {
            // Sudah login — refresh user agar email_verified_at ter-load fresh di session
            $user->refresh();
            Auth::login($user);
            $request->session()->regenerate();
        } else {
            // Verifikasi password yang diinput di halaman kode (untuk user tamu).
            if (isset($data['password']) && !Hash::check($data['password'], $user->password)) {
                return redirect()->route('verification.code.page')
                    ->withInput()
                    ->withErrors(['password' => 'Kata sandi salah.']);
            }
            Auth::login($user);
            $request->session()->regenerate();
        }

        $remember = $pending['remember'] ?? $request->boolean('remember');
        session()->forget('pending_verification');

        log_activity('login', 'User', $user->id,
            'Login sebagai ' . $user->email . ' (' . $user->role . ')');

        $successMessage = !empty($pending['set_password'])
            ? 'Kata sandi berhasil di-set. Sekarang kamu bisa login dengan email atau via Google.'
            : 'Email berhasil diverifikasi! Selamat datang, ' . $user->name . '.';

        $redirect = redirect()->route('home')->with('success', $successMessage);

        if ($remember) {
            $redirect->cookie('remember_email', $user->email, 60 * 24 * 30);
        }

        return $redirect;
    }

    private function generateVerificationCode(\App\Models\User $user): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($user->emailVerifications()->where('code', $code)->whereNull('verified_at')->exists());

        return $code;
    }

    /**
     * @return bool true bila email benar-benar terkirim (bukan sekadar masuk queue/log).
     */
    private function sendVerificationEmail(\App\Models\User $user, string $code): bool
    {
        $url = route('verification.code.page');

        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Halo {$user->name},\n\n"
                . "Terima kasih sudah mendaftar di Wardani Tour & Travel.\n"
                . "Kode verifikasi email kamu:\n\n"
                . "    {$code}\n\n"
                . "Masukkan kode di halaman verifikasi untuk mengaktifkan akun:\n"
                . "{$url}\n\n"
                . "Kode berlaku selama 10 menit. Jangan bagikan kode ini dengan siapa pun.\n\n"
                . "Jika kamu tidak mendaftar, abaikan email ini.\n\n"
                . "- Tim Wardani Tour & Travel",
                function ($m) use ($user, $code) {
                    $m->to($user->email, $user->name)
                      ->subject("Kode verifikasi: {$code} - Wardani Tour & Travel");
                }
            );

            return true;
        } catch (\Throwable $e) {
            // Jangan sampai pengiriman email gagal membuat halaman 500 dan akun
            // setengah jadi. Kode tetap tersimpan, user bisa "Kirim Ulang Kode".
            \Log::error('Gagal kirim kode verifikasi ke ' . $user->email . ': ' . $e->getMessage());

            return false;
        }
    }

    // ── LOGOUT ─────────────────────────────────────────────────────────────────

    public function logout(Request $request)
    {
        $rememberEmail = $request->cookie('remember_email');
        $user = Auth::user();

        Auth::logout();

        if ($user) {
            log_activity('logout', 'User', $user->id,
                'Logout dari ' . $user->email . ' (' . $user->role . ')');
        }

        $request->session()->flush();
        $request->session()->regenerate();

        if (session()->has('admin_ok')) {
            session()->forget('admin_ok');
        }

        $redirect = redirect()->route('home')->with('success', 'Kamu sudah keluar. Sampai jumpa lagi!');

        if ($rememberEmail) {
            $redirect->cookie('remember_email', $rememberEmail, 60 * 24 * 30);
        }

        return $redirect;
    }

    // ── GOOGLE OAUTH ──────────────────────────────────────────────────────────

    public function redirectToGoogle()
    {
        if (config('services.google.client_id') === '' || config('services.google.client_id') === null) {
            return redirect()->route('auth.login')
                ->with('error', 'Login Google belum dikonfigurasi. Hubungi admin.');
        }
        return \Laravel\Socialite\Facades\Socialite::driver('google')->redirect();
    }

    public function googleCallback()
    {
        try {
            $googleUser = \Laravel\Socialite\Facades\Socialite::driver('google')->user();
        } catch (\Exception $e) {
            \Log::error('Google OAuth gagal: ' . $e->getMessage(), [
                'redirect' => config('services.google.redirect'),
                'has_id'     => (bool) config('services.google.client_id'),
                'has_secret' => (bool) config('services.google.client_secret'),
            ]);

            return redirect()->route('auth.login')
                ->with('error', 'Gagal terhubung ke Google. Coba lagi.');
        }

        $providerId = 'google|' . $googleUser->getId();
        $email      = $googleUser->getEmail();

        // Cek akun existing: 1) via provider_id, 2) via email
        $matches = \App\Models\User::where('provider', $providerId)
            ->orWhere('email', $email)
            ->get();

        if ($matches->contains(fn ($match) => !$match->canLogIn())) {
            return redirect()->route('auth.login')->with('error', 'Akun ini tidak dapat digunakan untuk masuk.');
        }

        $user = $matches->first();

        if (!$user) {
            $user = \App\Models\User::create([
                'name'              => $googleUser->getName() ?: 'User Google',
                'email'             => $email,
                'password'          => Hash::make(str()->random(40)),
                'role'              => 'user',
                'provider'          => $providerId,
                'email_verified_at' => \Illuminate\Support\Facades\Date::now(),
            ]);
        } else {
            // Hubungkan akun existing dengan Google OAuth
            if (!$user->provider) {
                $user->provider = $providerId;
                if (!$user->email_verified_at) {
                    $user->email_verified_at = \Illuminate\Support\Facades\Date::now();
                }
                $user->save();
            }
        }

        Auth::login($user);
        request()->session()->regenerate();

        log_activity('login_google', 'User', $user->id,
            'Login Google sebagai ' . $user->email . ' (' . $user->role . ')');

        return $this->redirectAfterAuth();
    }

    // ── DASHBOARD ─────────────────────────────────────────────────────────────

    public function dashboard()
    {
        $user = Auth::user();

        if ($user->isStaff()) {
            return redirect()->route('admin.home');
        }

        $bookings = \App\Models\Booking::where('user_id', $user->id)
            ->latest('created_at')
            ->get();

        return view('auth.dashboard', ['user' => $user, 'bookings' => $bookings]);
    }

    public function myBookings()
    {
        $user = Auth::user();

        if ($user->isStaff()) {
            return redirect()->route('admin.home');
        }

        $bookings = \App\Models\Booking::where('user_id', $user->id)
            ->latest('created_at')
            ->get();

        return view('auth.bookings', ['user' => $user, 'bookings' => $bookings]);
    }

    // ── PRIVATE ───────────────────────────────────────────────────────────────

    private function redirectAfterAuth(): RedirectResponse
    {
        $user = Auth::user();

        if ($user && $user->isStaff()) {
            return redirect()->route('admin.home');
        }

        if (Auth::check() && session()->has('admin_ok')) {
            session()->forget('admin_ok');
        }

        $intended = session()->pull('url.intended', null);
        if ($intended) {
            return redirect($intended);
        }

        return redirect()->route('home');
    }
}
