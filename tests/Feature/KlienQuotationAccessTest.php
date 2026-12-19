<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Quotation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlienQuotationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_klien_hanya_bisa_melihat_penawaran_miliknya(): void
    {
        $klien = User::create([
            'name' => 'Klien Uji',
            'email' => 'klien-test@mail.com',
            'password' => bcrypt('password'),
            'role' => 'klien',
            'status' => 'active',
        ]);

        $miliknya = Quotation::create([
            'user_id' => 1,
            'quote_number' => 'QUO/KLIEN/001',
            'client_name' => 'Klien Uji',
            'client_email' => 'klien-test@mail.com',
            'items' => [['description' => 'Jasa A', 'quantity' => 1, 'unit_price' => 500000]],
            'subtotal' => 500000, 'discount' => 0, 'discount_amount' => 0,
            'tax' => 0, 'tax_amount' => 0, 'total' => 500000,
            'valid_until' => now()->addDays(30), 'status' => 'sent',
        ]);

        $milikOrang = Quotation::create([
            'user_id' => 1,
            'quote_number' => 'QUO/ORANG/001',
            'client_name' => 'Orang Lain',
            'client_email' => 'lain@mail.com',
            'items' => [['description' => 'Jasa B', 'quantity' => 1, 'unit_price' => 100000]],
            'subtotal' => 100000, 'discount' => 0, 'discount_amount' => 0,
            'tax' => 0, 'tax_amount' => 0, 'total' => 100000,
            'valid_until' => now()->addDays(30), 'status' => 'sent',
        ]);

        // ✅ Boleh: index & show miliknya
        $this->actingAs($klien)->get('/quotations')->assertOk();
        $this->actingAs($klien)->get('/quotations/' . $miliknya->id)->assertOk();

        // ⛔ Terlarang: penawaran milik email lain
        $this->actingAs($klien)->get('/quotations/' . $milikOrang->id)->assertForbidden();

        // ⛔ Terlarang: aksi kelola
        $this->actingAs($klien)->get('/quotations/create')->assertForbidden();
        $this->actingAs($klien)->get('/quotations/' . $miliknya->id . '/edit')->assertForbidden();
        $this->actingAs($klien)->delete('/quotations/' . $miliknya->id)->assertForbidden();
        $this->actingAs($klien)->post('/quotations/' . $miliknya->id . '/mark-status', ['status' => 'accepted'])->assertForbidden();
        $this->actingAs($klien)->post('/quotations/' . $miliknya->id . '/convert-invoice')->assertForbidden();
        $this->actingAs($klien)->post('/quotations/' . $miliknya->id . '/send-whatsapp')->assertForbidden();
        $this->actingAs($klien)->post('/quotations/' . $miliknya->id . '/send-email', ['subject' => 'x', 'message' => 'y'])->assertForbidden();

        // Index klien hanya menampilkan penawaran miliknya
        $response = $this->actingAs($klien)->get('/quotations');
        $response->assertSee('QUO/KLIEN/001');
        $response->assertDontSee('QUO/ORANG/001');
    }
}
