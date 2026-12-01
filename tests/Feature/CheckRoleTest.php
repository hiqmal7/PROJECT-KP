<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth', 'role:owner'])->get('/_role_owner', fn () => 'owner ok');
        Route::middleware(['auth', 'role:kasir,pramuniaga'])->get('/_role_shop', fn () => 'shop ok');
    }

    public function test_owner_dapat_mengakses_halaman_owner(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))
            ->get('/_role_owner')
            ->assertOk();
    }

    public function test_kasir_ditolak_mengakses_halaman_owner(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Kasir]))
            ->get('/_role_owner')
            ->assertForbidden();
    }

    public function test_kasir_dan_pramuniaga_dapat_mengakses_halaman_toko(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Kasir]))
            ->get('/_role_shop')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => Role::Pramuniaga]))
            ->get('/_role_shop')
            ->assertOk();
    }
}
