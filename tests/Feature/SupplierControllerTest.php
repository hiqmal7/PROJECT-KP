<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_owner_can_create_supplier(): void
    {
        $response = $this->actingAs($this->user('owner'))->post('/suppliers', [
            'name' => 'PT Sawargi Jaya',
            'phone' => '081234567890',
            'address' => 'Jl. Raya Sawargi No. 1',
        ]);

        $response->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'PT Sawargi Jaya']);
    }

    public function test_owner_can_update_supplier(): void
    {
        $supplier = Supplier::create(['name' => 'PT Sawargi Jaya']);

        $response = $this->actingAs($this->user('owner'))->put('/suppliers/'.$supplier->id, [
            'name' => 'PT Sawargi Baru',
            'phone' => '089876543210',
        ]);

        $response->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => 'PT Sawargi Baru']);
    }

    public function test_owner_can_delete_supplier_without_stock_ins(): void
    {
        $supplier = Supplier::create(['name' => 'PT Sawargi Jaya']);

        $response = $this->actingAs($this->user('owner'))->delete('/suppliers/'.$supplier->id);

        $response->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_supplier_with_stock_ins_cannot_be_deleted(): void
    {
        $user = $this->user('owner');
        $supplier = Supplier::create(['name' => 'PT Sawargi Jaya']);
        StockIn::create([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'invoice_number' => 'INV-001',
            'total_items' => 1,
        ]);

        $response = $this->actingAs($user)->delete('/suppliers/'.$supplier->id);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_supplier_with_products_cannot_be_deleted(): void
    {
        $supplier = Supplier::create(['name' => 'PT Sawargi Jaya']);
        $category = Category::create(['name' => 'Semen']);

        Product::create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'name' => 'Semen Supplier',
            'stock' => 10,
            'safety_stock_limit' => 2,
            'price' => 65000,
            'unit' => 'sak',
        ]);

        $response = $this->actingAs($this->user('owner'))->delete('/suppliers/'.$supplier->id);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_non_owner_cannot_manage_suppliers(): void
    {
        $response = $this->actingAs($this->user('kasir'))->get('/suppliers');

        $response->assertForbidden();
    }

    public function test_index_search_ajax_mengembalikan_json(): void
    {
        Supplier::create(['name' => 'PT Maju Jaya']);

        $this->actingAs($this->user('owner'))
            ->getJson('/suppliers?search=Maju')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'PT Maju Jaya');
    }
}
