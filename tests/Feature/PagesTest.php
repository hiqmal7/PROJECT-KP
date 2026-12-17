<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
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
            'name' => 'Semen Tiga Roda '.uniqid(),
            'stock' => 50,
            'safety_stock_limit' => 10,
            'price' => 55000,
            'unit' => 'sak',
        ]);
    }

    private function transactionWithDelivery(User $user, string $deliveryStatus = 'pending'): Transaction
    {
        $product = $this->product();

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-PAGES-'.uniqid(),
            'total_price' => 55000,
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 55000,
            'subtotal' => 55000,
        ]);

        $transaction->delivery()->create([
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1',
            'status' => $deliveryStatus,
        ]);

        return $transaction;
    }

    public function test_kasir_can_view_transaction_pages(): void
    {
        $kasir = $this->user('kasir');

        $this->actingAs($kasir)->get('/transactions')->assertOk();
        $this->actingAs($kasir)->get('/transactions/create')->assertOk();
    }

    public function test_kasir_can_view_own_transaction_detail(): void
    {
        $kasir = $this->user('kasir');
        $transaction = $this->transactionWithDelivery($kasir);

        $this->actingAs($kasir)->get('/transactions/'.$transaction->id)
            ->assertOk()
            ->assertSee($transaction->invoice_number)
            ->assertSee('Budi');
    }

    public function test_kasir_cannot_view_other_kasir_transaction(): void
    {
        $owner = $this->user('owner');
        $transaction = $this->transactionWithDelivery($owner);

        $this->actingAs($this->user('kasir'))->get('/transactions/'.$transaction->id)
            ->assertForbidden();
    }

    public function test_pramuniaga_can_view_stock_in_pages(): void
    {
        $pramuniaga = $this->user('pramuniaga');
        $stockIn = StockIn::create([
            'supplier_id' => Supplier::create(['name' => 'PT Sawargi '.uniqid()])->id,
            'user_id' => $pramuniaga->id,
            'invoice_number' => 'SI-'.uniqid(),
            'total_items' => 1,
        ]);

        $this->actingAs($pramuniaga)->get('/stock-ins')->assertOk();
        $this->actingAs($pramuniaga)->get('/stock-ins/create')->assertOk();
        $this->actingAs($pramuniaga)->get('/stock-ins/'.$stockIn->id)
            ->assertOk()
            ->assertSee($stockIn->invoice_number);
    }

    public function test_kasir_cannot_access_stock_in_create(): void
    {
        $this->actingAs($this->user('kasir'))->get('/stock-ins/create')
            ->assertForbidden();
    }

    public function test_delivery_pages_render(): void
    {
        $owner = $this->user('owner');
        $transaction = $this->transactionWithDelivery($owner, 'pending');
        $delivery = $transaction->delivery;

        $this->actingAs($owner)->get('/deliveries')->assertOk();

        $this->actingAs($this->user('pramuniaga'))->get('/deliveries/'.$delivery->id)
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Proses Pengiriman');
    }

    public function test_owner_can_view_delivery_detail(): void
    {
        $transaction = $this->transactionWithDelivery($this->user('owner'), 'dikirim');
        $delivery = $transaction->delivery;

        $this->actingAs($this->user('owner'))->get('/deliveries/'.$delivery->id)
            ->assertOk()
            ->assertSee($delivery->driver_name ?? 'Budi');
    }

    public function test_product_list_is_paginated(): void
    {
        $owner = $this->user('owner');
        $category = Category::create(['name' => 'Kategori '.uniqid()]);

        for ($i = 0; $i < 16; $i++) {
            Product::create([
                'category_id' => $category->id,
                'name' => 'Produk Paginasi '.$i,
                'stock' => 5,
                'safety_stock_limit' => 2,
                'price' => 10000 + $i,
                'unit' => 'pcs',
            ]);
        }

        $response = $this->actingAs($owner)->get('/products');

        $response->assertOk();
        $this->assertSame(2, $response->viewData('products')->lastPage());
    }

    public function test_transaction_page_shows_receipt(): void
    {
        $kasir = $this->user('kasir');
        $transaction = $this->transactionWithDelivery($kasir, 'pending');

        $this->actingAs($kasir)->get('/transactions/'.$transaction->id)
            ->assertOk()
            ->assertSee('KAS-SAWARGI')
            ->assertSee('Cetak Struk');
    }

    public function test_report_pages_render_print_header(): void
    {
        $owner = $this->user('owner');
        $this->transactionWithDelivery($owner, 'pending');

        foreach (['sales', 'inventory', 'stock-movements', 'deliveries'] as $report) {
            $response = $this->actingAs($owner)->get('/reports/'.$report);

            $response->assertOk();
            $response->assertSee('Toko Bangunan Sawargi Jaya');
            $response->assertSee('Cetak PDF');
        }
    }

    /**
     * Regresi bug tabel kosong: script Alpine harus ikut ter-render
     * (layout punya @stack('scripts')), memakai event alpine:init,
     * dan input pencarian berada di dalam scope x-data.
     */
    public function test_master_data_pages_render_alpine_table_wiring(): void
    {
        $owner = $this->user('owner');

        $pages = [
            '/products' => 'productsTable',
            '/categories' => 'categoriesTable',
            '/suppliers' => 'suppliersTable',
        ];

        foreach ($pages as $path => $component) {
            $html = $this->actingAs($owner)->get($path)->assertOk()->getContent();

            $this->assertStringContainsString("Alpine.data('{$component}'", $html, $path);
            $this->assertStringContainsString('alpine:init', $html, $path);
            $this->assertMatchesRegularExpression(
                '/x-data="'.$component.'\(\)"[\s\S]{0,1500}x-model="search"/',
                $html,
                $path
            );
        }
    }
}
