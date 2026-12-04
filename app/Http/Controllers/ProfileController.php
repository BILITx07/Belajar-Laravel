<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use App\Models\User;
use App\Notifications\EmailChangeCodeNotification;
use Throwable;

class ProfileController extends Controller
{
    private const EMAIL_CHANGE_CODE_EXPIRY_MINUTES = 10;

    private const EMAIL_CHANGE_RESEND_WAIT_SECONDS = 60;

    private const EMAIL_CHANGE_MAX_ATTEMPTS = 5;

    /**
     * Tampilkan halaman profil pengguna yang sedang login.
     */
    public function index()
    {
        return view('profile.index', [
            'user' => Auth::user(),
            'pendingEmailChange' => session('pending_email_change.email'),
        ]);
    }

    /**
     * Perbarui data profil (nama).
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'   => 'required|string|max:255',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'avatar.image'  => 'Berkas avatar harus berupa gambar.',
            'avatar.mimes'  => 'Format gambar avatar harus jpg, jpeg, png, atau webp.',
            'avatar.max'    => 'Ukuran foto profil maksimal 2MB.',
        ]);

        $user->name = $request->name;

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
                }
                $oldPublic = public_path('storage/' . $user->avatar);
                if (file_exists($oldPublic)) {
                    @unlink($oldPublic);
                }
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;

            // Salin juga ke public/storage agar selalu bisa dilayani langsung di Windows
            $publicDest = public_path('storage/' . $path);
            $publicDir = dirname($publicDest);
            if (!file_exists($publicDir)) {
                @mkdir($publicDir, 0755, true);
            }
            @copy(storage_path('app/public/' . $path), $publicDest);
        }

        $user->save();

        return back()->with('success_profile', 'Profil berhasil diperbarui.');
    }

    /**
     * Kirim kode verifikasi ke alamat email baru sebelum mengganti email akun.
     */
    public function sendEmailChangeCode(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'email_change_current_password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email baru wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email_change_current_password.required' => 'Password saat ini wajib diisi untuk mengganti email.',
        ]);

        $user = Auth::user();
        $email = Str::lower(trim($validated['email']));

        if (!Hash::check($validated['email_change_current_password'], $user->password)) {
            return back()->withErrors([
                'email_change_current_password' => 'Password saat ini salah.',
            ])->withInput($request->only('email'));
        }

        if (Str::lower($user->email) === $email) {
            return back()->withErrors([
                'email' => 'Alamat email baru harus berbeda dari email yang sedang terdaftar.',
            ])->withInput($request->only('email'));
        }

        if ($this->emailIsUsedByAnotherUser($email, $user->id)) {
            return back()->withErrors([
                'email' => 'Alamat email tersebut sudah digunakan akun lain.',
            ])->withInput($request->only('email'));
        }

        $sentAt = (int) $request->session()->get('email_change_code_sent_at', 0);
        if ($sentAt && now()->timestamp < $sentAt + self::EMAIL_CHANGE_RESEND_WAIT_SECONDS) {
            return back()->withErrors([
                'email' => 'Tunggu satu menit sebelum meminta kode verifikasi lagi.',
            ])->withInput($request->only('email'));
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->withErrors([
                'email' => 'Pengiriman email belum dikonfigurasi. Atur SMTP pada environment hosting.',
            ])->withInput($request->only('email'));
        }

        $code = (string) random_int(100000, 999999);

        try {
            Notification::route('mail', $email)->notify(
                new EmailChangeCodeNotification($code, self::EMAIL_CHANGE_CODE_EXPIRY_MINUTES)
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'email' => 'Kode verifikasi tidak dapat dikirim. Periksa konfigurasi SMTP lalu coba lagi.',
            ])->withInput($request->only('email'));
        }

        $request->session()->put('pending_email_change', [
            'email' => $email,
            'token_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EMAIL_CHANGE_CODE_EXPIRY_MINUTES)->timestamp,
            'attempts' => 0,
        ]);
        $request->session()->put('email_change_code_sent_at', now()->timestamp);

        return back()->with(
            'email_change_status',
            'Kode verifikasi telah dikirim ke alamat email baru. Kode berlaku selama 10 menit.'
        );
    }

    /**
     * Verifikasi OTP dan terapkan alamat email baru ke akun.
     */
    public function verifyEmailChangeCode(Request $request)
    {
        $validated = $request->validate([
            'email_change_code' => ['required', 'digits:6'],
        ], [
            'email_change_code.required' => 'Kode verifikasi wajib diisi.',
            'email_change_code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
        ]);

        $pending = $request->session()->get('pending_email_change');
        if (!is_array($pending) || empty($pending['email']) || empty($pending['token_hash'])) {
            $request->session()->forget('pending_email_change');

            return back()->withErrors([
                'email_change_code' => 'Tidak ada permintaan perubahan email yang aktif. Minta kode baru.',
            ]);
        }

        if (now()->timestamp > (int) ($pending['expires_at'] ?? 0)) {
            $request->session()->forget('pending_email_change');

            return back()->withErrors([
                'email_change_code' => 'Kode verifikasi sudah kedaluwarsa. Minta kode baru.',
            ]);
        }

        if (!Hash::check($validated['email_change_code'], $pending['token_hash'])) {
            $attempts = (int) ($pending['attempts'] ?? 0) + 1;
            if ($attempts >= self::EMAIL_CHANGE_MAX_ATTEMPTS) {
                $request->session()->forget('pending_email_change');

                return back()->withErrors([
                    'email_change_code' => 'Batas percobaan tercapai. Minta kode verifikasi baru.',
                ]);
            }

            $pending['attempts'] = $attempts;
            $request->session()->put('pending_email_change', $pending);

            return back()->withErrors([
                'email_change_code' => 'Kode verifikasi salah. Periksa email dan coba kembali.',
            ]);
        }

        $user = Auth::user();
        $email = Str::lower($pending['email']);
        if ($this->emailIsUsedByAnotherUser($email, $user->id)) {
            $request->session()->forget('pending_email_change');

            return back()->withErrors([
                'email' => 'Alamat email tersebut sudah digunakan akun lain. Ajukan perubahan dengan email lain.',
            ]);
        }

        $oldEmail = $user->email;
        $user->forceFill([
            'email' => $email,
            'email_verified_at' => now(),
        ])->save();

        DB::table('password_reset_tokens')
            ->whereIn('email', array_unique([$oldEmail, $email]))
            ->delete();

        $request->session()->forget(['pending_email_change', 'email_change_code_sent_at']);

        return back()->with('success_profile', 'Alamat email berhasil diperbarui dan diverifikasi.');
    }

    /**
     * Perbarui password langsung dari halaman profil.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal harus 8 karakter.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success_password', 'Password berhasil diperbarui.');
    }

    private function emailIsUsedByAnotherUser(string $email, int $userId): bool
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('id', '!=', $userId)
            ->exists();
    }
}
