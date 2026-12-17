<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\StockInController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StockInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('auth')->post('/stock-ins', [StockInController::class, 'store'])->name('stock-ins.store');
        Route::middleware('auth')->get('/stock-ins/{stockIn}', [StockInController::class, 'show'])->name('stock-ins.show');

        app('router')->getRoutes()->refreshNameLookups();
    }

    private function makeProduct(Supplier $supplier, int $stock = 50): Product
    {
        $category = Category::firstOrCreate(['name' => 'Semen']);

        return Product::create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'name' => 'Semen Tiga Roda '.uniqid(),
            'stock' => $stock,
            'safety_stock_limit' => 10,
            'price' => 85000,
            'unit' => 'sak',
        ]);
    }

    public function test_pramuniaga_mencatat_barang_masuk_menambah_stok_dan_movement(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Material Jaya']);
        $product = $this->makeProduct($supplier, 50);

        $response = $this->actingAs($user)->post('/stock-ins', [
            'supplier_id' => $supplier->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 20, 'price' => 78000],
            ],
        ]);

        $response->assertRedirect();
        $product->refresh();

        $this->assertSame(70, $product->stock);
        $this->assertDatabaseHas('stock_ins', [
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'total_items' => 20,
        ]);
        $this->assertDatabaseHas('stock_in_details', [
            'product_id' => $product->id,
            'quantity' => 20,
            'price' => 78000.00,
            'subtotal' => 1560000.00,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 20,
            'stock_before' => 50,
            'stock_after' => 70,
        ]);
    }

    public function test_form_barang_masuk_memuat_pemetaan_supplier_produk(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplierA = Supplier::create(['name' => 'PT Material Jaya']);
        $supplierB = Supplier::create(['name' => 'PT Kayu Sejahtera']);
        $this->makeProduct($supplierA);
        $this->makeProduct($supplierB);

        $this->actingAs($user)->get('/stock-ins/create')
            ->assertOk()
            ->assertSee('name="supplier_id"', false)
            ->assertSee('data-supplier="'.$supplierA->id.'"', false)
            ->assertSee('data-supplier="'.$supplierB->id.'"', false);
    }

    public function test_barang_masuk_ditolak_tanpa_item(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Material Jaya']);

        $response = $this->actingAs($user)
            ->post('/stock-ins', ['supplier_id' => $supplier->id, 'items' => []]);

        $response->assertRedirect();

        $this->assertTrue(session('errors')->has('items'));
    }

    public function test_barang_masuk_ditolak_jika_produk_bukan_dari_supplier_terpilih(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Material Jaya']);
        $otherSupplier = Supplier::create(['name' => 'PT Kayu Sejahtera']);
        $product = $this->makeProduct($otherSupplier, 50);

        $response = $this->actingAs($user)->post('/stock-ins', [
            'supplier_id' => $supplier->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'price' => 78000],
            ],
        ]);

        $response->assertRedirect();
        $this->assertTrue(session('errors')->has('items.0.product_id'));

        $this->assertSame(50, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_ins', 0);
        $this->assertDatabaseCount('stock_in_details', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_barang_masuk_ditolak_untuk_produk_tanpa_supplier(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Material Jaya']);
        $category = Category::create(['name' => 'Semen']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Tanpa Supplier',
            'stock' => 10,
            'safety_stock_limit' => 2,
            'price' => 10000,
            'unit' => 'sak',
        ]);

        $response = $this->actingAs($user)->post('/stock-ins', [
            'supplier_id' => $supplier->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'price' => 9000],
            ],
        ]);

        $this->assertTrue(session('errors')->has('items.0.product_id'));
    }

    public function test_filter_tanggal_barang_masuk_tidak_error_dan_nilai_filter_pertahan(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);

        $response = $this->actingAs($owner)->get('/stock-ins?date_from=2026-01-01&date_to=2026-12-31');

        $response
            ->assertOk()
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('value="2026-12-31"', false);
    }

    public function test_filter_tanggal_tidak_valid_dan_kosong_tetap_aman_dan_pertahan(): void
    {
        $pramuniaga = User::factory()->create(['role' => Role::Pramuniaga]);

        $this->actingAs($pramuniaga)
            ->get('/stock-ins?date_from=bukan-tanggal&date_to=')
            ->assertOk()
            ->assertDontSee('value="bukan-tanggal"', false);

        $this->actingAs($pramuniaga)->get('/stock-ins')->assertOk();
    }

    public function test_paginasi_barang_masuk_hanya_tampil_bila_minimal_sepuluh_data(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Paginasi Jaya']);
        $product = $this->makeProduct($supplier, 500);

        $catat = function () use ($user, $supplier, $product) {
            $this->actingAs($user)->post('/stock-ins', [
                'supplier_id' => $supplier->id,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'price' => 78000],
                ],
            ])->assertRedirect();
        };

        foreach (range(1, 9) as $index) {
            $catat();
        }

        $this->actingAs($user)->get('/stock-ins')
            ->assertOk()
            ->assertDontSee('Navigasi Halaman', false);

        $catat();

        $this->actingAs($user)->get('/stock-ins')
            ->assertOk()
            ->assertSee('Navigasi Halaman', false);
    }

    public function test_nomor_urut_barang_masuk_ikuti_offset_halaman(): void
    {
        $user = User::factory()->create(['role' => Role::Pramuniaga]);
        $supplier = Supplier::create(['name' => 'PT Nomor Urut Jaya']);
        $product = $this->makeProduct($supplier, 500);

        foreach (range(1, 11) as $index) {
            $this->actingAs($user)->post('/stock-ins', [
                'supplier_id' => $supplier->id,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'price' => 78000],
                ],
            ])->assertRedirect();
        }

        $this->actingAs($user)->get('/stock-ins')
            ->assertOk()
            ->assertSee('w-14 text-center">No</th>', false)
            ->assertSee('class="text-center">1</td>', false)
            ->assertDontSee('class="text-center">11</td>', false);

        $this->actingAs($user)->get('/stock-ins?page=2')
            ->assertOk()
            ->assertSee('class="text-center">11</td>', false);
    }
}
