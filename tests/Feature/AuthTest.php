<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role, string $email = 'user@example.com'): User
    {
        return User::factory()->create([
            'name' => 'User '.$role->value,
            'email' => $email,
            'role' => $role,
        ]);
    }

    public function test_login_berhasil_mengarah_ke_dashboard(): void
    {
        $this->makeUser(Role::Owner);

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_dengan_remember_menyimpan_cookie(): void
    {
        $this->makeUser(Role::Owner);

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $response->assertCookieNotExpired(auth()->getRecallerName());
    }

    public function test_login_gagal_mengembalikan_error(): void
    {
        $this->makeUser(Role::Owner);

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'salah-password',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_mengembalikan_ke_login(): void
    {
        $user = $this->makeUser(Role::Kasir);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_halaman_yang_diproteksi_mengarah_ke_login(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->get('/reports/sales')
            ->assertRedirect(route('login'));
    }

    public function test_pramuniaga_dilarang_membuka_transaksi(): void
    {
        $pramuniaga = $this->makeUser(Role::Pramuniaga);

        $this->actingAs($pramuniaga)->get('/transactions/create')->assertForbidden();
        $this->actingAs($pramuniaga)->get('/transactions')->assertForbidden();
    }

    public function test_kasir_dilarang_membuka_laporan_dan_barang_masuk(): void
    {
        $kasir = $this->makeUser(Role::Kasir);

        $this->actingAs($kasir)->get('/reports/sales')->assertForbidden();
        $this->actingAs($kasir)->get('/stock-ins/create')->assertForbidden();
    }

    public function test_pramuniaga_dilarang_membuka_stok_dan_pengguna(): void
    {
        $pramuniaga = $this->makeUser(Role::Pramuniaga);

        $this->actingAs($pramuniaga)->get('/stok')->assertForbidden();
        $this->actingAs($pramuniaga)->get('/users')->assertForbidden();
    }

    public function test_kasir_dilarang_membuka_mutasi_dan_pengiriman(): void
    {
        $kasir = $this->makeUser(Role::Kasir);

        $this->actingAs($kasir)->get('/stock-movements')->assertForbidden();
        $this->actingAs($kasir)->get('/deliveries')->assertForbidden();
    }
}
