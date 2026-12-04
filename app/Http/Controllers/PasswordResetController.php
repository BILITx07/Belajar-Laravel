<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetController extends Controller
{
    private const CODE_EXPIRY_MINUTES = 10;

    private const SEND_THROTTLE_SECONDS = 60;

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);
        $email = Str::lower(trim($validated['email']));

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->withInput()->withErrors([
                'email' => 'Pengiriman email belum dikonfigurasi. Atur SMTP Gmail pada environment hosting.',
            ]);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $status = 'Jika alamat email terdaftar, kode verifikasi akan dikirim. Periksa kotak masuk dan folder spam.';

        if (!$user) {
            return back()
                ->withInput()
                ->with('status', $status)
                ->with('reset_code_requested', true)
                ->with('reset_email', $email);
        }

        $existingCode = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if ($existingCode && Carbon::parse($existingCode->created_at)->addSeconds(self::SEND_THROTTLE_SECONDS)->isFuture()) {
            return back()
                ->withInput()
                ->with('status', $status)
                ->with('reset_code_requested', true)
                ->with('reset_email', $user->email);
        }

        $code = (string) random_int(100000, 999999);
        $tokenHash = Hash::make($code);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $tokenHash, 'created_at' => now()]
        );

        try {
            $user->notify(new PasswordResetCodeNotification($code, self::CODE_EXPIRY_MINUTES));
        } catch (Throwable $exception) {
            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->where('token', $tokenHash)
                ->delete();
            report($exception);

            return back()->withInput()->withErrors([
                'email' => 'Kode tidak dapat dikirim. Periksa konfigurasi SMTP Gmail pada hosting lalu coba lagi.',
            ]);
        }

        RateLimiter::clear('password-reset-code:' . $request->ip() . ':' . Str::lower($user->email));

        return back()
            ->withInput()
            ->with('status', $status)
            ->with('reset_code_requested', true)
            ->with('reset_email', $user->email);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $email = Str::lower(trim($validated['email']));
        $rateLimitKey = 'password-reset-code:' . $request->ip() . ':' . $email;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            return back()->withInput($request->only('email'))->withErrors([
                'code' => 'Terlalu banyak percobaan. Minta kode baru sebelum mencoba kembali.',
            ])->with('reset_code_requested', true)->with('reset_email', $email);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $storedEmail = $user ? $user->email : $email;
        $record = DB::table('password_reset_tokens')->where('email', $storedEmail)->first();
        $isExpired = !$record || !$record->created_at ||
            Carbon::parse($record->created_at)->addMinutes(self::CODE_EXPIRY_MINUTES)->isPast();

        if ($isExpired || !Hash::check($validated['code'], $record->token)) {
            RateLimiter::hit($rateLimitKey, self::CODE_EXPIRY_MINUTES * 60);

            if ($isExpired && $record) {
                DB::table('password_reset_tokens')->where('email', $storedEmail)->delete();
            }

            return back()->withInput($request->only('email'))->withErrors([
                'code' => 'Kode tidak valid atau sudah kedaluwarsa. Minta kode baru untuk melanjutkan.',
            ])->with('reset_code_requested', true)->with('reset_email', $email);
        }

        if (!$user) {
            DB::table('password_reset_tokens')->where('email', $storedEmail)->delete();

            return back()->withErrors([
                'email' => 'Akun tidak ditemukan. Silakan minta kode verifikasi baru.',
            ]);
        }

        $user->forceFill(['password' => $validated['password']])->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        RateLimiter::clear($rateLimitKey);

        return redirect()->route('login')->with('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
    }
}
