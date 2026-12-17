<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\DamagedItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DamagedItemControllerTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makeProduct(int $stock = 20, string $name = 'Baja Ringan'): Product
    {
        return Product::create([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'name' => $name,
            'stock' => $stock,
            'safety_stock_limit' => 5,
            'price' => 85000,
            'unit' => 'batang',
        ]);
    }

    public function test_owner_dan_pramuniaga_dapat_melihat_modul_barang_rusak(): void
    {
        $owner = $this->makeUser('owner');
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct();

        DamagedItem::create([
            'product_id' => $product->id,
            'user_id' => $pramuniaga->id,
            'type' => StockMovementType::Rusak,
            'quantity' => 2,
            'stock_before' => 20,
            'stock_after' => 18,
            'notes' => 'Pecah saat bongkar',
        ]);

        $this->actingAs($owner)->get('/damaged-items')
            ->assertOk()
            ->assertSee('Total Barang Rusak')
            ->assertSee('Baja Ringan')
            ->assertSee($product->category->name)
            ->assertSee('Pecah saat bongkar')
            ->assertSee($pramuniaga->name);

        $this->actingAs($pramuniaga)->get('/damaged-items')
            ->assertOk()
            ->assertSee('Total Barang Rusak');
    }

    public function test_kasir_tidak_dapat_melihat_modul_barang_rusak(): void
    {
        $kasir = $this->makeUser('kasir');

        $this->actingAs($kasir)->get('/damaged-items')->assertForbidden();
    }

    public function test_pramuniaga_mencatat_barang_rusak(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $response = $this->actingAs($pramuniaga)->post('/damaged-items', [
            'product_id' => $product->id,
            'type' => 'rusak',
            'quantity' => 2,
            'notes' => 'Pecah / patah',
        ]);

        $response->assertRedirect(route('damaged-items.index'));
        $response->assertSessionHas('success', 'Tersimpan: 2 Baja Ringan dicatat rusak. Stok sekarang 18.');

        $this->assertSame(18, $product->fresh()->stock);
        $this->assertSame(2, $product->fresh()->damaged_stock);
        $this->assertDatabaseHas('damaged_items', [
            'product_id' => $product->id,
            'user_id' => $pramuniaga->id,
            'type' => 'rusak',
            'quantity' => 2,
            'stock_before' => 20,
            'stock_after' => 18,
            'notes' => 'Pecah / patah',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $pramuniaga->id,
            'type' => 'rusak',
            'quantity' => 2,
            'stock_before' => 20,
            'stock_after' => 18,
            'note' => 'Pecah / patah',
        ]);
        $this->assertNotNull(DamagedItem::first()->stock_movement_id);
    }

    public function test_pramuniaga_mencatat_barang_hilang_tanpa_menambah_stok_rusak(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $response = $this->actingAs($pramuniaga)->post('/damaged-items', [
            'product_id' => $product->id,
            'type' => 'hilang',
            'quantity' => 3,
            'notes' => 'Tidak ditemukan di gudang',
        ]);

        $response->assertRedirect(route('damaged-items.index'));

        $this->assertSame(17, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->damaged_stock);
        $this->assertDatabaseHas('damaged_items', [
            'product_id' => $product->id,
            'type' => 'hilang',
            'quantity' => 3,
            'notes' => 'Tidak ditemukan di gudang',
        ]);
    }

    public function test_jumlah_melebihi_stok_ditolak(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $response = $this->actingAs($pramuniaga)->post('/damaged-items', [
            'product_id' => $product->id,
            'type' => 'rusak',
            'quantity' => 21,
            'notes' => 'Pecah',
        ]);

        $response->assertSessionHasErrors(['quantity' => 'Jumlah melebihi stok saat ini (20).']);
        $this->assertSame(20, $product->fresh()->stock);
        $this->assertDatabaseCount('damaged_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_keterangan_wajib_diisi(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $response = $this->actingAs($pramuniaga)->post('/damaged-items', [
            'product_id' => $product->id,
            'type' => 'rusak',
            'quantity' => 2,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors(['notes' => 'Keterangan wajib diisi.']);
        $this->assertSame(20, $product->fresh()->stock);
        $this->assertDatabaseCount('damaged_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_owner_dan_kasir_tidak_dapat_mencatat_barang_rusak(): void
    {
        $owner = $this->makeUser('owner');
        $kasir = $this->makeUser('kasir');
        $product = $this->makeProduct(20);

        foreach ([$owner, $kasir] as $user) {
            $this->actingAs($user)->post('/damaged-items', [
                'product_id' => $product->id,
                'type' => 'rusak',
                'quantity' => 1,
                'notes' => 'Pecah',
            ])->assertForbidden();
        }

        $this->assertSame(20, $product->fresh()->stock);
        $this->assertDatabaseCount('damaged_items', 0);
    }

    public function test_form_mencatat_terbuka_dari_route_create(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $this->makeProduct();

        $this->actingAs($pramuniaga)->get('/damaged-items/create')
            ->assertRedirect(route('damaged-items.index', ['catat' => 1]));

        $this->actingAs($pramuniaga)->get('/damaged-items?catat=1')
            ->assertOk()
            ->assertSee('"open":true', false);
    }

    public function test_filter_dan_statistik_barang_rusak(): void
    {
        $owner = $this->makeUser('owner');
        $pramuniaga = $this->makeUser('pramuniaga');
        $rusak = $this->makeProduct(20, 'Baja Rusak');
        $hilang = $this->makeProduct(20, 'Semen Hilang');

        DamagedItem::create([
            'product_id' => $rusak->id,
            'user_id' => $pramuniaga->id,
            'type' => StockMovementType::Rusak,
            'quantity' => 2,
            'stock_before' => 20,
            'stock_after' => 18,
            'notes' => 'Alasan rusak unik',
        ]);

        DamagedItem::create([
            'product_id' => $hilang->id,
            'user_id' => $pramuniaga->id,
            'type' => StockMovementType::Hilang,
            'quantity' => 4,
            'stock_before' => 20,
            'stock_after' => 16,
            'notes' => 'Alasan hilang unik',
        ]);

        $this->actingAs($owner)->get('/damaged-items?type=rusak')
            ->assertOk()
            ->assertSee('Alasan rusak unik')
            ->assertDontSee('Alasan hilang unik')
            ->assertViewHas('stats', fn (array $stats) => $stats === [
                'rusak' => 2,
                'hilang' => 4,
                'records' => 2,
                'products' => 2,
            ]);

        $this->actingAs($owner)->get('/damaged-items?q=Semen')
            ->assertOk()
            ->assertSee('Alasan hilang unik')
            ->assertDontSee('Alasan rusak unik');
    }

    public function test_owner_dapat_membatalkan_catatan_dan_mengembalikan_stok(): void
    {
        $owner = $this->makeUser('owner');
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $this->actingAs($pramuniaga)->post('/damaged-items', [
            'product_id' => $product->id,
            'type' => 'rusak',
            'quantity' => 2,
            'notes' => 'Salah catat',
        ]);

        $item = DamagedItem::firstOrFail();

        $this->actingAs($owner)->delete(route('damaged-items.destroy', $item))
            ->assertRedirect(route('damaged-items.index'))
            ->assertSessionHas('success', 'Catatan Baja Ringan dibatalkan dan stok dikembalikan.');

        $this->assertSame(20, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->damaged_stock);
        $this->assertDatabaseCount('damaged_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_pramuniaga_tidak_dapat_membatalkan_catatan(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct(20);

        $item = DamagedItem::create([
            'product_id' => $product->id,
            'user_id' => $pramuniaga->id,
            'type' => StockMovementType::Hilang,
            'quantity' => 1,
            'stock_before' => 20,
            'stock_after' => 19,
            'notes' => 'Hilang',
        ]);

        $this->actingAs($pramuniaga)->delete(route('damaged-items.destroy', $item))->assertForbidden();
        $this->assertDatabaseHas('damaged_items', ['id' => $item->id]);
    }

    public function test_mutasi_stok_tidak_lagi_menampilkan_kontrol_barang_rusak(): void
    {
        $pramuniaga = $this->makeUser('pramuniaga');
        $product = $this->makeProduct();

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $pramuniaga->id,
            'type' => StockMovementType::Rusak,
            'quantity' => 1,
            'stock_before' => 20,
            'stock_after' => 19,
            'note' => 'Catatan rusak lama',
        ]);

        $this->actingAs($pramuniaga)->get('/stock-movements')
            ->assertOk()
            ->assertDontSee('Catat Barang Rusak / Hilang')
            ->assertDontSee('damage-modal', false)
            ->assertDontSee('Catatan rusak lama');
    }

    public function test_nomor_urut_barang_rusak_ikuti_offset_halaman(): void
    {
        $owner = $this->makeUser('owner');
        $product = $this->makeProduct();

        foreach (range(1, 11) as $index) {
            DamagedItem::create([
                'product_id' => $product->id,
                'user_id' => $owner->id,
                'type' => StockMovementType::Rusak,
                'quantity' => 1,
                'stock_before' => 20,
                'stock_after' => 19,
                'notes' => 'Catatan nomor urut '.$index,
            ]);
        }

        $this->actingAs($owner)->get('/damaged-items')
            ->assertOk()
            ->assertSee('w-14 text-center">No</th>', false)
            ->assertSee('class="text-center">1</td>', false)
            ->assertDontSee('class="text-center">11</td>', false);

        $this->actingAs($owner)->get('/damaged-items?page=2')
            ->assertOk()
            ->assertSee('class="text-center">11</td>', false);
    }
}
