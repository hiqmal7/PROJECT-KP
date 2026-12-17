<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_owner_can_create_category(): void
    {
        $response = $this->actingAs($this->user('owner'))->post('/categories', [
            'name' => 'Peralatan',
            'description' => 'Alat pertukangan',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Peralatan']);
    }

    public function test_owner_can_update_category(): void
    {
        $category = Category::create(['name' => 'Peralatan']);

        $response = $this->actingAs($this->user('owner'))->put('/categories/'.$category->id, [
            'name' => 'Peralatan Listrik',
            'description' => 'Alat kelistrikan',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Peralatan Listrik']);
    }

    public function test_owner_can_delete_empty_category(): void
    {
        $category = Category::create(['name' => 'Peralatan']);

        $response = $this->actingAs($this->user('owner'))->delete('/categories/'.$category->id);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Semen']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Semen Tiga Roda',
            'stock' => 8,
            'safety_stock_limit' => 10,
            'price' => 55000,
            'unit' => 'sak',
        ]);

        $response = $this->actingAs($this->user('owner'))->delete('/categories/'.$category->id);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        Category::create(['name' => 'Semen']);

        $response = $this->actingAs($this->user('owner'))->post('/categories', ['name' => 'Semen']);

        $response->assertSessionHasErrors('name');
    }

    public function test_non_owner_cannot_manage_categories(): void
    {
        $response = $this->actingAs($this->user('pramuniaga'))->get('/categories');

        $response->assertForbidden();
    }

    public function test_index_menghitung_jumlah_produk_per_kategori_otomatis(): void
    {
        $category = Category::create(['name' => 'Semen']);

        foreach (['Semen A', 'Semen B'] as $name) {
            Product::create([
                'category_id' => $category->id,
                'name' => $name,
                'stock' => 8,
                'safety_stock_limit' => 2,
                'price' => 55000,
                'unit' => 'sak',
            ]);
        }

        $response = $this->actingAs($this->user('owner'))->get('/categories');
        $response->assertOk();

        $categories = $response->viewData('categories');
        $this->assertTrue($categories->contains('name', 'Semen'));
        $this->assertSame(2, $categories->firstWhere('name', 'Semen')->products_count);
    }

    public function test_form_kategori_hanya_nama_dan_deskripsi(): void
    {
        $html = $this->actingAs($this->user('owner'))
            ->get(route('categories.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringNotContainsString('name="products_count"', $html);
        $this->assertStringNotContainsString('Jumlah Produk', $html);
    }

    public function test_index_search_ajax_mengembalikan_json(): void
    {
        Category::create(['name' => 'Semen Roda']);

        $this->actingAs($this->user('owner'))
            ->getJson('/categories?search=Semen')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Semen Roda');
    }
}
