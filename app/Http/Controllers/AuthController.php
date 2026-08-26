<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Tampilkan form login.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    /**
     * Proses autentikasi.
     */
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string', // Bisa username atau email
            'password' => 'required|string',
        ], [
            'login.required' => 'Email atau Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $login = $credentials['login'];
        $throttleKey = Str::lower($login) . '|' . $request->ip();

        // 1. Cek Rate Limiting (Maksimal 5 kali percobaan per menit)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => sprintf(
                    'Terlalu banyak percobaan login. Silakan coba lagi dalam %d detik.',
                    $seconds
                ),
            ]);
        }

        // 2. Tentukan field pencarian (email atau username)
        $fieldType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($fieldType, $login)->first();

        // 3. Cek apakah user ada dan password cocok
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60); // decay 1 menit

            throw ValidationException::withMessages([
                'login' => 'Username/Email atau Kata Sandi salah.',
            ]);
        }

        // 4. Cek apakah status aktif
        if ($user->status !== 'active') {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'login' => 'Akun Anda dinonaktifkan. Silakan hubungi Super Admin.',
            ]);
        }

        // 5. Bersihkan rate limiter dan login-kan user
        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));

        // Update tracking login
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Catat di Activity Log
        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('authentication')
            ->log('Pengguna berhasil masuk ke dalam sistem');

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('toast_success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    /**
     * Proses logout.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            activity()
                ->causedBy($user)
                ->useLog('authentication')
                ->log('Pengguna berhasil keluar dari sistem');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('toast_success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Tampilkan halaman edit profil.
     */
    public function showProfile()
    {
        $user = Auth::user();
        return view('auth.profile', compact('user'));
    }

    /**
     * Update profil pengguna.
     */
    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash|unique:users,username,' . $user->id,
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda strip (-), dan garis bawah (_).',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh pengguna lain.',
            'password.min' => 'Kata sandi baru minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'];

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('user_management')
            ->log('Memperbarui informasi profil mandiri');

        return redirect()->route('profile')
            ->with('toast_success', 'Profil Anda berhasil diperbarui.');
    }
}
