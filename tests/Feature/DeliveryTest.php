<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\DeliveryController;
use App\Models\Delivery;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->post('/deliveries/{delivery}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.update-status');
        Route::middleware(['web', 'auth'])->get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');

        app('router')->getRoutes()->refreshNameLookups();
    }

    private function makeDelivery(string $status = 'pending'): Delivery
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);

        $transaction = Transaction::create([
            'user_id' => $kasir->id,
            'invoice_number' => 'INV-TEST-'.uniqid(),
            'total_price' => 100000,
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
        ]);

        return $transaction->delivery()->create([
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1',
            'status' => $status,
        ]);
    }

    private function postStatus(Delivery $delivery, array $payload)
    {
        return $this->actingAs(User::factory()->create(['role' => Role::Pramuniaga]))
            ->post("/deliveries/{$delivery->id}/status", $payload);
    }

    public function test_pramuniaga_mengubah_status_dengan_driver(): void
    {
        $delivery = $this->makeDelivery();

        $this->postStatus($delivery, ['status' => 'diproses', 'driver_name' => 'Pak Joko'])
            ->assertRedirect();

        $delivery->refresh();
        $this->assertSame('diproses', $delivery->status->value);
        $this->assertSame('Pak Joko', $delivery->driver_name);
    }

    public function test_transisi_ilegal_ditolak(): void
    {
        $delivery = $this->makeDelivery();

        $this->postStatus($delivery, ['status' => 'selesai'])
            ->assertRedirect();

        $delivery->refresh();
        $this->assertSame('pending', $delivery->status->value);
        $this->assertStringContainsString('tidak dapat diubah', (string) session('error'));
    }

    public function test_transisi_dengan_langkah_penuh(): void
    {
        $delivery = $this->makeDelivery();
        $user = User::factory()->create(['role' => Role::Pramuniaga]);

        $this->actingAs($user)->post("/deliveries/{$delivery->id}/status", ['status' => 'diproses', 'driver_name' => 'Sopir A'])->assertRedirect();
        $delivery->refresh();
        $this->assertSame('diproses', $delivery->status->value);
        $this->assertSame('Sopir A', $delivery->driver_name);

        // Lanjut status tanpa mengirim driver_name — nilainya harus bertahan.
        $this->actingAs($user)->post("/deliveries/{$delivery->id}/status", ['status' => 'dikirim'])->assertRedirect();
        $delivery->refresh();
        $this->assertSame('dikirim', $delivery->status->value);
        $this->assertSame('Sopir A', $delivery->driver_name);

        $this->actingAs($user)->post("/deliveries/{$delivery->id}/status", ['status' => 'selesai'])->assertRedirect();
        $delivery->refresh();
        $this->assertSame('selesai', $delivery->status->value);
        $this->assertSame('Sopir A', $delivery->driver_name);
    }

    public function test_driver_name_tidak_bisa_diubah_setelah_diproses(): void
    {
        $delivery = $this->makeDelivery();
        $user = User::factory()->create(['role' => Role::Pramuniaga]);

        $this->actingAs($user)->post("/deliveries/{$delivery->id}/status", [
            'status' => 'diproses',
            'driver_name' => 'Pak Joko',
        ])->assertRedirect();

        // Coba kirim driver berbeda saat transisi lanjut — ditolak validasi.
        $this->actingAs($user)->post("/deliveries/{$delivery->id}/status", [
            'status' => 'dikirim',
            'driver_name' => 'Sopir Baru',
        ])->assertRedirect()->assertSessionHasErrors('driver_name');

        $delivery->refresh();
        $this->assertSame('diproses', $delivery->status->value);
        $this->assertSame('Pak Joko', $delivery->driver_name);
    }

    public function test_halaman_detail_mengunci_driver_setelah_diproses(): void
    {
        $delivery = $this->makeDelivery('diproses');
        $delivery->update(['driver_name' => 'Pak Joko']);
        $user = User::factory()->create(['role' => Role::Pramuniaga]);

        $this->actingAs($user)
            ->get("/deliveries/{$delivery->id}")
            ->assertOk()
            ->assertSee('Pak Joko')
            ->assertSee('terkunci')
            ->assertDontSee('name="driver_name"', false);
    }

    public function test_halaman_detail_menampilkan_input_driver_saats_pending(): void
    {
        $delivery = $this->makeDelivery();
        $user = User::factory()->create(['role' => Role::Pramuniaga]);

        $this->actingAs($user)
            ->get("/deliveries/{$delivery->id}")
            ->assertOk()
            ->assertSee('name="driver_name"', false)
            ->assertDontSee('terkunci');
    }

    public function test_driver_wajib_diisi_saat_menuju_diproses(): void
    {
        $delivery = $this->makeDelivery();

        $this->postStatus($delivery, ['status' => 'diproses'])
            ->assertRedirect()
            ->assertSessionHasErrors('driver_name');
        $delivery->refresh();
        $this->assertSame('pending', $delivery->status->value);
    }

    public function test_kasir_tidak_boleh_mengubah_status(): void
    {
        $delivery = $this->makeDelivery();

        $this->actingAs(User::factory()->create(['role' => Role::Kasir]))
            ->post("/deliveries/{$delivery->id}/status", ['status' => 'diproses', 'driver_name' => 'Pak Joko'])
            ->assertForbidden();

        $delivery->refresh();
        $this->assertSame('pending', $delivery->status->value);
    }

    public function test_filter_tanggal_pengiriman_tidak_error_dan_nilai_filter_pertahan(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->makeDelivery();

        $this->actingAs($owner)
            ->get('/deliveries?date_from=2026-12-02&date_to=2026-12-31')
            ->assertOk()
            ->assertSee('value="2026-12-02"', false)
            ->assertSee('value="2026-12-31"', false);
    }

    public function test_filter_tanggal_pengiriman_kosong_dan_tidak_valid_tetap_aman(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->makeDelivery();

        // Tombol Filter selalu mengirim date_from/date_to (kosong) — tidak boleh error.
        $this->actingAs($owner)
            ->get('/deliveries?status=pending&date_from=&date_to=')
            ->assertOk()
            ->assertSee('value="pending" selected', false);

        $this->actingAs($owner)
            ->get('/deliveries?date_from=bukan-tanggal&date_to=')
            ->assertOk()
            ->assertDontSee('value="bukan-tanggal"', false);
    }

    public function test_paginasi_pengiriman_hanya_tampil_bila_minimal_sepuluh_data(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);

        foreach (range(1, 9) as $index) {
            $this->makeDelivery();
        }

        $this->actingAs($owner)->get('/deliveries')
            ->assertOk()
            ->assertDontSee('Navigasi Halaman', false);

        $this->makeDelivery();

        $this->actingAs($owner)->get('/deliveries')
            ->assertOk()
            ->assertSee('Navigasi Halaman', false);
    }

    public function test_nomor_urut_pengiriman_ikuti_offset_halaman(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);

        foreach (range(1, 11) as $index) {
            $this->makeDelivery();
        }

        $this->actingAs($owner)->get('/deliveries')
            ->assertOk()
            ->assertSee('w-14 text-center">No</th>', false)
            ->assertSee('class="text-center">1</td>', false)
            ->assertDontSee('class="text-center">11</td>', false);

        $this->actingAs($owner)->get('/deliveries?page=2')
            ->assertOk()
            ->assertSee('class="text-center">11</td>', false);
    }
}
