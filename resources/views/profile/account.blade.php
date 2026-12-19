@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')

@php $isKlien = auth()->user()?->isKlien(); @endphp

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-0">👤 Profil Saya</h3>
        <small class="text-muted">Kelola data akun Anda — nama, email, no. HP, dan password.</small>
    </div>
    <span class="badge bg-{{ $user->roleColor() }}">{{ $user->roleLabel() }}</span>
</div>

<div class="row g-4">
    <!-- Data Profil -->
    <div class="col-lg-7">
        <div class="card card-stat p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-person me-2"></i>Data Profil</h6>
            <form method="POST" action="{{ route('profile.account.update') }}">
                @csrf

                @if($isKlien)
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle"></i> <strong>Penting:</strong> Invoice & penawaran Anda terhubung ke <strong>email</strong> akun ini.
                    Jika email diganti, dokumen lama yang tercatat dengan email sebelumnya tidak akan tampil lagi di akun Anda.
                </div>
                @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email *</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-muted">Dipakai untuk login & menerima invoice/penawaran.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxxx">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-brand text-white px-4">
                    <i class="bi bi-save"></i> Simpan Profil
                </button>
            </form>
        </div>
    </div>

    <!-- Ganti Password -->
    <div class="col-lg-5">
        <div class="card card-stat p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-shield-lock me-2"></i>Ganti Password</h6>
            <form method="POST" action="{{ route('profile.account.password') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Saat Ini *</label>
                    <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Baru *</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" minlength="8">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-muted">Minimal 8 karakter.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Konfirmasi Password Baru *</label>
                    <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-outline-danger px-4">
                    <i class="bi bi-key"></i> Ganti Password
                </button>
            </form>
        </div>

        <!-- Info Akun -->
        <div class="card card-stat p-4 mt-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Info Akun</h6>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Bergabung</span>
                <strong>{{ $user->created_at->format('d/m/Y') }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Role</span>
                <strong>{{ $user->roleLabel() }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-0">
                <span class="text-muted">Status</span>
                <span class="badge bg-{{ $user->isActive() ? 'success' : 'warning' }}">{{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        </div>
    </div>
</div>

@endsection
