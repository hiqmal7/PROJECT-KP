<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\DashboardController;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        app('router')->getRoutes()->refreshNameLookups();
    }

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makeProduct(int $stock = 5, int $safety = 10): Product
    {
        $category = Category::create(['name' => 'Kategori Test']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Test '.uniqid(),
            'stock' => $stock,
            'safety_stock_limit' => $safety,
            'minimum_stock' => $safety,
            'price' => 85000,
            'unit' => 'sak',
        ]);
    }

    private function makeTransaction(User $user, float $total = 100000): Transaction
    {
        return Transaction::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-TEST-'.uniqid(),
            'total_price' => $total,
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
        ]);
    }

    public function test_owner_melihat_statistik_lengkap(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $low = $this->makeProduct(3, 10);
        $this->makeTransaction($owner, 150000);

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertOk()
            ->assertSee('href="'.route('products.index').'"', false)
            ->assertViewHas('totalProducts', 1)
            ->assertViewHas('todayTransactions', 1)
            ->assertViewHas('todayRevenue', 150000.0)
            ->assertViewHas('pendapatanHariIni', 150000.0)
            ->assertViewHas('pendapatanMingguIni', 150000.0)
            ->assertViewHas('pendapatanBulanIni', 150000.0)
            ->assertViewHas('totalPendapatan', 150000.0)
            ->assertViewHas('lowStockProducts', fn ($products) => $products->contains('id', $low->id))
            ->assertViewHas('recentTransactions', fn ($transactions) => $transactions->count() === 1)
            ->assertViewHas('recentMovements', fn ($movements) => $movements->count() === 0)
            ->assertSee('Pendapatan Periode')
            ->assertSee('Total Minggu Ini: Rp 150.000');
    }

    public function test_owner_melihat_filter_pendapatan_periode(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $this->makeProduct(5, 10);

        // Transaksi hari ini (masuk minggu, bulan, dan semua waktu)
        $this->makeTransaction($owner, 150000);

        // Transaksi 40 hari lalu (hanya masuk "semua waktu", di luar bulan berjalan)
        $old = $this->makeTransaction($owner, 50000);
        $old->created_at = now()->subDays(40);
        $old->save();

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('pendapatanHariIni', 150000.0)
            ->assertViewHas('pendapatanMingguIni', 150000.0)
            ->assertViewHas('pendapatanBulanIni', 150000.0)
            ->assertViewHas('totalPendapatan', 200000.0)
            ->assertSee('Pendapatan Periode')
            ->assertSee('Minggu Ini')
            ->assertSee('Bulan Ini')
            ->assertSee('Semua Waktu')
            ->assertSee('Total Minggu Ini: Rp 150.000');
    }

    public function test_kasir_hanya_melihat_transaksinya_sendiri(): void
    {
        $kasirA = $this->makeUser(Role::Kasir);
        $kasirB = $this->makeUser(Role::Kasir);

        $this->makeTransaction($kasirB, 200000);

        $response = $this->actingAs($kasirA)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('todayTransactions', 0)
            ->assertViewHas('todayRevenue', 0.0)
            ->assertViewHas('recentTransactions', fn ($transactions) => $transactions->count() === 0)
            ->assertViewMissing('lowStockProducts');
    }

    public function test_pramuniaga_melihat_stok_menipis_dan_mutasi(): void
    {
        $pramuniaga = $this->makeUser(Role::Pramuniaga);
        $low = $this->makeProduct(2, 10);

        StockMovement::create([
            'product_id' => $low->id,
            'user_id' => $pramuniaga->id,
            'type' => 'in',
            'quantity' => 2,
            'stock_before' => 0,
            'stock_after' => 2,
            'reference_type' => 'App\Models\StockInDetail',
            'reference_id' => 1,
        ]);

        $response = $this->actingAs($pramuniaga)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('lowStockProducts', fn ($products) => $products->contains('id', $low->id))
            ->assertViewHas('recentMovements', fn ($movements) => $movements->count() === 1)
            ->assertViewMissing('totalProducts');
    }
}
