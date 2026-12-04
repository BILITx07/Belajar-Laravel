<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{
    public function index()
    {
        return view('login.index', [
            'title' => 'Login',
        ]);
    }

    public function authenticate(Request $request)
    {
        // Deteksi Honeypot (bot otomatis biasanya mengisi semua input tersembunyi)
        if (!empty($request->input('_hp_check'))) {
            return back()->with('loginError', 'Akses diblokir: Terdeteksi aktivitas bot.');
        }

        // Validasi username atau email dan password
        $request->validate([
            'identity' => 'required|string|max:255',
            'password' => 'required',
        ], [
            'identity.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Verifikasi Google reCAPTCHA v3 (Invisible) jika secret key dikonfigurasi
        $recaptchaSecret = config('services.recaptcha.secret_key');
        if (!empty($recaptchaSecret)) {
            $token = $request->input('g-recaptcha-response');
            if (empty($token)) {
                return back()
                    ->withInput($request->only('identity'))
                    ->with('loginError', 'Verifikasi keamanan reCAPTCHA gagal (token kosong). Silakan refresh halaman.');
            }

            try {
                $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $recaptchaSecret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

                $result = $response->json();
                $minScore = (float) config('services.recaptcha.minimum_score', 0.5);

                if (empty($result['success']) || (isset($result['score']) && $result['score'] < $minScore)) {
                    return back()
                        ->withInput($request->only('identity'))
                        ->with('loginError', 'Akses diblokir: Terdeteksi aktivitas mencurigakan oleh reCAPTCHA.');
                }
            } catch (\Throwable $e) {
                logger()->error('reCAPTCHA validation error: ' . $e->getMessage());
            }
        }

        $identity = strtolower(trim($request->input('identity')));
        if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            $user = User::whereRaw('LOWER(email) = ?', [$identity])->first();
        } else {
            $user = User::whereRaw('LOWER(username) = ?', [$identity])->first();

            if (!$user) {
                $matchingUsersQuery = User::whereRaw('LOWER(name) = ?', [$identity]);

                if (!strpbrk($identity, '%_\\')) {
                    $matchingUsersQuery->orWhereRaw('LOWER(email) LIKE ?', [$identity . '@%']);
                }

                $matchingUsers = $matchingUsersQuery
                    ->limit(2)
                    ->get();

                if ($matchingUsers->count() === 1) {
                    $user = $matchingUsers->first();
                }
            }
        }

        // Proses autentikasi login
        if ($user && Auth::attempt(['email' => $user->email, 'password' => $request->input('password')], false)) {
            $request->session()->regenerate();
            $request->session()->flash('just_logged_in', true);
            Auth::user()->update(['last_login_at' => now()]);

            return redirect()->intended('/dashboard');
        }

        // Jika email atau password salah
        return back()
            ->withInput($request->only('identity'))
            ->with('loginError', 'Login gagal! Periksa kembali username/email dan password Anda.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->boolean('auto')) {
            return redirect()->route('peta');
        }

        return redirect()->route('login')->with(
            'status',
            'Anda telah berhasil keluar dari akun petugas.'
        );
    }
}