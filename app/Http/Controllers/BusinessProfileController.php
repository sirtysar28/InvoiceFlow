<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\Request;

class BusinessProfileController extends Controller
{
    public function index()
    {
        $profile = BusinessProfile::current();
        return view('profile.business', compact('profile'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_name' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'signature' => 'nullable|image|mimes:jpg,jpeg,png|max:1024',
            'signature_data' => 'nullable|string',
            'remove_signature' => 'nullable',
        ]);

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');
            $validated['logo'] = $path;
        }

        // ===== Tanda tangan digital =====
        // Sumber 1: upload file gambar
        if ($request->hasFile('signature')) {
            $validated['signature'] = $request->file('signature')->store('signatures', 'public');
        }
        // Sumber 2: hasil gambar langsung di canvas (base64 dataURL)
        elseif ($request->filled('signature_data')) {
            $data = (string) $request->input('signature_data');

            if (preg_match('#^data:image/(png|jpeg);base64,#', $data, $m)) {
                $bytes = base64_decode(substr($data, strpos($data, ',') + 1)) ?: '';

                if (strlen($bytes) > 100) {
                    $ext = $m[1] === 'jpeg' ? 'jpg' : 'png';
                    $path = 'signatures/' . uniqid('sig_') . '.' . $ext;
                    \Illuminate\Support\Facades\Storage::disk('public')->put($path, $bytes);
                    $validated['signature'] = $path;
                }
            }
        }

        // Hapus tanda tangan lama
        if ($request->boolean('remove_signature')) {
            $validated['signature'] = null;
        }

        $validated['user_id'] = auth()->id();

        $profile = BusinessProfile::updateOrCreate(
            // SaaS: 1 profil per perusahaan (SA = platform)
            ['company_id' => auth()->user()?->company_id],
            $validated
        );

        \App\Services\ActivityLogger::log('profile.update', 'Profil Bisnis', 'Memperbarui profil bisnis "' . $validated['business_name'] . '"');

        return back()->with('success', 'Profil bisnis berhasil disimpan! ✅');
    }
}
