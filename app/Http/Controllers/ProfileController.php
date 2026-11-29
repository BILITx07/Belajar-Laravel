<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil pengguna yang sedang login.
     */
    public function index()
    {
        return view('profile.index', [
            'user' => Auth::user(),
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
}
