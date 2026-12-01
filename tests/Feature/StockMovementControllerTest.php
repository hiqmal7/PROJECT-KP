<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function product(): Product
    {
        return Product::create([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'name' => 'Cat Tembok Avitex',
            'stock' => 20,
            'safety_stock_limit' => 5,
            'price' => 55000,
            'unit' => 'pcs',
        ]);
    }

    private function movement(User $user, string $type): StockMovement
    {
        return StockMovement::create([
            'product_id' => $this->product()->id,
            'user_id' => $user->id,
            'type' => $type,
            'quantity' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
        ]);
    }

    public function test_pramuniaga_can_view_stock_movements(): void
    {
        $user = $this->user('pramuniaga');
        $this->movement($user, 'in');

        $response = $this->actingAs($user)->get('/stock-movements');

        $response->assertOk();
        $response->assertSee('Cat Tembok Avitex');
    }

    public function test_can_filter_movements_by_type(): void
    {
        $user = $this->user('owner');
        $semen = $this->product();
        $cat = Product::create([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'name' => 'Cat Dulux',
            'stock' => 30,
            'safety_stock_limit' => 5,
            'price' => 75000,
            'unit' => 'pcs',
        ]);

        StockMovement::create([
            'product_id' => $semen->id,
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
        ]);
        StockMovement::create([
            'product_id' => $cat->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 2,
            'stock_before' => 30,
            'stock_after' => 28,
        ]);

        $response = $this->actingAs($user)->get('/stock-movements?type=in');

        $response->assertOk();
        $response->assertSee('Cat Tembok Avitex');
        $response->assertSee('>15<', false);
        $response->assertDontSee('>28<', false);
    }
}
