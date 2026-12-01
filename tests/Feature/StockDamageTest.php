<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockDamageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makeProduct(int $stock = 20, int $minimum = 0, string $name = 'Baja'): Product
    {
        return Product::create([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'name' => $name,
            'stock' => $stock,
            'safety_stock_limit' => 5,
            'minimum_stock' => $minimum,
            'price' => 85000,
            'unit' => 'batang',
        ]);
    }

    private function makeMovement(Product $product, User $user, StockMovementType $type, int $quantity = 1, ?string $note = null): StockMovement
    {
        return StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => 10,
            'stock_after' => 10,
            'note' => $note,
        ]);
    }

    public function test_ringkasan_stok_barang_memakai_mutasi_rusak_dan_minimum(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $product = $this->makeProduct(5, 10);

        $this->makeMovement($product, $owner, StockMovementType::Rusak, 2, 'Pecah');
        $this->makeMovement($product, $owner, StockMovementType::Hilang, 3, 'Hilang');

        $response = $this->actingAs($owner)->get('/stok');

        $response->assertOk()
            ->assertViewHas('summary', function (array $summary) {
                return $summary['available'] === 5
                    && $summary['damaged'] === 2
                    && $summary['low_stock_count'] === 1
                    && $summary['product_count'] === 1;
            })
            ->assertViewHas('products', fn ($products) => (int) $products->first()->rusak_quantity === 2)
            ->assertSee('Barang Tersedia')
            ->assertSee('Barang Rusak');
    }

    public function test_produk_dengan_minimum_nol_tidak_dihitung_menipis(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $this->makeProduct(0, 0);

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('stockSummary', fn (array $summary) => $summary['low_stock_count'] === 0);
    }

    public function test_laporan_stok_memakai_total_mutasi_rusak(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $product = $this->makeProduct(15);
        $product->update(['damaged_stock' => 99]);

        $this->makeMovement($product, $owner, StockMovementType::Rusak, 4, 'Basah / berkarat');

        $response = $this->actingAs($owner)->get('/reports/inventory');

        $response->assertOk()
            ->assertViewHas('products', fn ($products) => (int) $products->first()->rusak_quantity === 4)
            ->assertSee('Stok Rusak');
    }

    public function test_filter_stok_barang_menipis_dan_rusak(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $lowStock = $this->makeProduct(5, 10, 'Baja Menipis');
        $damaged = $this->makeProduct(50, 10, 'Baja Rusak');

        $this->makeMovement($damaged, $owner, StockMovementType::Rusak, 2, 'Pecah');

        $this->actingAs($owner)->get('/stok?filter=menipis')
            ->assertOk()
            ->assertViewHas('products', function ($products) use ($lowStock, $damaged) {
                $ids = $products->getCollection()->pluck('id');

                return $ids->contains($lowStock->id) && ! $ids->contains($damaged->id);
            });

        $this->actingAs($owner)->get('/stok?filter=rusak')
            ->assertOk()
            ->assertViewHas('products', function ($products) use ($lowStock, $damaged) {
                $ids = $products->getCollection()->pluck('id');

                return $ids->contains($damaged->id) && ! $ids->contains($lowStock->id);
            });
    }

    public function test_pencarian_produk_di_mutasi_stok(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $baja = $this->makeProduct();
        $semen = Product::create([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'name' => 'Semen Gresik',
            'stock' => 30,
            'safety_stock_limit' => 5,
            'price' => 65000,
            'unit' => 'sak',
        ]);

        $this->makeMovement($baja, $owner, StockMovementType::In, 5);
        $this->makeMovement($semen, $owner, StockMovementType::In, 2);

        $this->actingAs($owner)->get('/stock-movements?q=Semen')
            ->assertOk()
            ->assertViewHas('movements', function ($movements) {
                $names = $movements->getCollection()->pluck('product.name');

                return $names->count() === 1 && $names->first() === 'Semen Gresik';
            });
    }

    public function test_halaman_mutasi_dan_stok_menampilkan_kondisi_kosong(): void
    {
        $owner = $this->makeUser(Role::Owner);

        $this->actingAs($owner)->get('/stock-movements')
            ->assertOk()
            ->assertSee('Tidak ada mutasi yang cocok dengan filter ini.');

        $this->actingAs($owner)->get('/stok')
            ->assertOk()
            ->assertSee('Belum ada produk terdaftar');
    }

    public function test_panel_stok_menipis_dashboard_maksimal_lima_produk(): void
    {
        $owner = $this->makeUser(Role::Owner);

        foreach (range(1, 6) as $index) {
            $this->makeProduct(2, 10, 'Produk Menipis '.$index);
        }

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('lowStockProducts', fn ($products) => $products->count() === 5);
    }
}
