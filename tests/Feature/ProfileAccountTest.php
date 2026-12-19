<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_klien_bisa_update_profil_dan_ganti_password(): void
    {
        $klien = User::create([
            'name' => 'Klien Lama', 'email' => 'klien@lama.com',
            'password' => bcrypt('password-lama'), 'role' => 'klien', 'status' => 'active',
        ]);

        // Halaman profil tampil
        $this->actingAs($klien)->get('/profile/account')->assertOk()->assertSee('Klien Lama');

        // Update nama, email, phone
        $this->actingAs($klien)->post('/profile/account', [
            'name' => 'Klien Baru', 'email' => 'klien@baru.com', 'phone' => '081299887766',
        ])->assertRedirect();

        $klien->refresh();
        $this->assertSame('Klien Baru', $klien->name);
        $this->assertSame('klien@baru.com', $klien->email);
        $this->assertSame('081299887766', $klien->phone);

        // Email dipakai akun lain → ditolak
        User::create(['name' => 'X', 'email' => 'dipakai@mail.com', 'password' => bcrypt('x'), 'role' => 'klien', 'status' => 'active']);
        $this->actingAs($klien)->post('/profile/account', [
            'name' => 'Klien Baru', 'email' => 'dipakai@mail.com', 'phone' => '0812',
        ])->assertSessionHasErrors('email');

        // Ganti password: password lama salah → ditolak
        $this->actingAs($klien)->post('/profile/account/password', [
            'current_password' => 'SALAH-BANGET', 'password' => 'password-baru123', 'password_confirmation' => 'password-baru123',
        ])->assertSessionHasErrors('current_password');

        // Ganti password: benar → sukses
        $this->actingAs($klien)->post('/profile/account/password', [
            'current_password' => 'password-lama', 'password' => 'password-baru123', 'password_confirmation' => 'password-baru123',
        ])->assertRedirect()->assertSessionHas('success');

        $klien->refresh();
        $this->assertTrue(Hash::check('password-baru123', $klien->password));

        // Konfirmasi tidak cocok → error
        $this->actingAs($klien)->post('/profile/account/password', [
            'current_password' => 'password-baru123', 'password' => 'lain-lagi456', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
    }
}
