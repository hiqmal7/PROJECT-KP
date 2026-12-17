<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function category(): Category
    {
        return Category::create([
            'name' => 'Kategori '.uniqid(),
            'description' => 'Bahan masonry',
        ]);
    }

    private function supplier(): Supplier
    {
        return Supplier::create(['name' => 'Supplier '.uniqid()]);
    }

    public function test_owner_can_create_product(): void
    {
        $supplier = $this->supplier();

        $response = $this->actingAs($this->user('owner'))->post('/products', [
            'category_id' => $this->category()->id,
            'supplier_id' => $supplier->id,
            'name' => 'Paku Beton 5cm',
            'stock' => 10,
            'safety_stock_limit' => 5,
            'price' => 1500,
            'unit' => 'sak',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Paku Beton 5cm',
            'stock' => 10,
            'supplier_id' => $supplier->id,
            'is_active' => true,
        ]);
    }

    public function test_owner_can_update_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category()->id,
            'name' => 'Paku Beton 5cm',
            'stock' => 10,
            'safety_stock_limit' => 5,
            'price' => 1500,
            'unit' => 'sak',
        ]);

        $response = $this->actingAs($this->user('owner'))->put('/products/'.$product->id, [
            'category_id' => $product->category_id,
            'supplier_id' => $this->supplier()->id,
            'name' => 'Paku Beton 6cm',
            'safety_stock_limit' => 8,
            'price' => 1800,
            'unit' => 'sak',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Paku Beton 6cm', 'safety_stock_limit' => 8, 'price' => 1800]);
    }

    public function test_owner_can_update_product_with_existing_unit(): void
    {
        $product = Product::create([
            'category_id' => $this->category()->id,
            'name' => 'Bata Merah',
            'stock' => 100,
            'safety_stock_limit' => 10,
            'price' => 800,
            'unit' => 'buah',
        ]);

        $response = $this->actingAs($this->user('owner'))->put('/products/'.$product->id, [
            'category_id' => $product->category_id,
            'supplier_id' => $this->supplier()->id,
            'name' => $product->name,
            'safety_stock_limit' => 10,
            'price' => 800,
            'unit' => 'buah',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'unit' => 'buah']);
    }

    public function test_tambah_produk_memperbarui_jumlah_produk_kategori_otomatis(): void
    {
        $category = $this->category();

        $this->actingAs($this->user('owner'))->post('/products', [
            'category_id' => $category->id,
            'supplier_id' => $this->supplier()->id,
            'name' => 'Paku Beton 5cm',
            'stock' => 10,
            'safety_stock_limit' => 5,
            'price' => 1500,
            'unit' => 'sak',
        ])->assertRedirect();

        $this->assertSame(1, Category::withCount('products')->find($category->id)->products_count);
    }

    public function test_pindah_kategori_produk_mengubah_jumlah_produk(): void
    {
        $catA = $this->category();
        $catB = $this->category();
        $product = Product::create([
            'category_id' => $catA->id,
            'name' => 'Paku Beton 5cm',
            'stock' => 10,
            'safety_stock_limit' => 5,
            'price' => 1500,
            'unit' => 'sak',
        ]);

        $this->actingAs($this->user('owner'))->put('/products/'.$product->id, [
            'category_id' => $catB->id,
            'supplier_id' => $this->supplier()->id,
            'name' => 'Paku Beton 6cm',
            'safety_stock_limit' => 8,
            'price' => 1800,
            'unit' => 'sak',
        ])->assertRedirect();

        $this->assertSame(0, Category::withCount('products')->find($catA->id)->products_count);
        $this->assertSame(1, Category::withCount('products')->find($catB->id)->products_count);
    }

    public function test_owner_can_deactivate_and_reactivate_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category()->id,
            'name' => 'Cat Tembok',
            'stock' => 3,
            'safety_stock_limit' => 5,
            'price' => 55000,
            'unit' => 'pcs',
        ]);

        $this->actingAs($this->user('owner'))->delete('/products/'.$product->id)
            ->assertRedirect(route('products.index'));

        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($this->user('owner'))->patch('/products/'.$product->id.'/activate')
            ->assertRedirect(route('products.index'));

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_duplicate_product_name_is_rejected(): void
    {
        Product::create([
            'category_id' => $this->category()->id,
            'name' => 'Batako Press',
            'stock' => 5,
            'safety_stock_limit' => 2,
            'price' => 3500,
            'unit' => 'pcs',
        ]);

        $response = $this->actingAs($this->user('owner'))->post('/products', [
            'category_id' => $this->category()->id,
            'supplier_id' => $this->supplier()->id,
            'name' => 'Batako Press',
            'safety_stock_limit' => 2,
            'price' => 3500,
            'unit' => 'pcs',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('products', 1);
    }

    public function test_supplier_wajib_dipilih_saat_membuat_produk(): void
    {
        $response = $this->actingAs($this->user('owner'))->post('/products', [
            'category_id' => $this->category()->id,
            'name' => 'Produk Tanpa Supplier',
            'safety_stock_limit' => 2,
            'price' => 3500,
            'unit' => 'pcs',
        ]);

        $response->assertSessionHasErrors('supplier_id');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_non_owner_cannot_manage_products(): void
    {
        $response = $this->actingAs($this->user('kasir'))->get('/products');

        $response->assertForbidden();
    }

    public function test_index_search_ajax_mengembalikan_json(): void
    {
        Product::create([
            'category_id' => $this->category()->id,
            'supplier_id' => $this->supplier()->id,
            'name' => 'Semen Portland',
            'stock' => 10,
            'safety_stock_limit' => 5,
            'price' => 1000,
            'unit' => 'sak',
        ]);

        $this->actingAs($this->user('owner'))
            ->getJson('/products?search=Semen')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Semen Portland');
    }
}
