<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Profil Akun sendiri (semua role, terutama klien/customer):
 * ganti nama, email, no. HP, dan password.
 */
class ProfileController extends Controller
{
    public function index()
    {
        return view('profile.account', ['user' => auth()->user()]);
    }

    /** Update data profil: nama, email, no. HP. */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30|regex:/^[0-9+\\-\\s()]+$/',
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
            'phone.regex'  => 'Nomor HP hanya boleh angka, +, spasi, tanda kurung, dan strip.',
        ]);

        $emailBerubah = strtolower($validated['email']) !== strtolower($user->email);

        $user->update([
            'name'  => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?: null,
        ]);

        ActivityLogger::log('profile.account', 'Profil Akun', 'Memperbarui profil akun sendiri (' . $validated['email'] . ')');

        $msg = 'Profil berhasil diperbarui! ✅';

        // Klien: invoice & penawaran terhubung via email — ingatkan dampaknya
        if ($emailBerubah && $user->isKlien()) {
            $msg .= ' Catatan: invoice/penawaran lama yang tercatat dengan email lama tidak akan tampil lagi di akun Anda.';
        }

        return back()->with('success', $msg);
    }

    /** Ganti password — wajib tahu password lama. */
    public function updatePassword(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'password.min'       => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->update(['password' => $validated['password']]);

        ActivityLogger::log('profile.password', 'Profil Akun', 'Mengganti password akun sendiri');

        return back()->with('success', 'Password berhasil diganti! 🔒');
    }
}
