<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\TransactionController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('auth')->post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::middleware(['web', 'auth'])->get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::middleware(['web', 'auth'])->get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::middleware(['web', 'auth'])->post('/transactions/{transaction}/picked-up', [TransactionController::class, 'markPickedUp'])->name('transactions.mark-picked-up');

        app('router')->getRoutes()->refreshNameLookups();
    }

    private function makeProduct(int $stock = 50, float $price = 85000): Product
    {
        $category = Category::create(['name' => 'Semen']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Semen Tiga Roda '.uniqid(),
            'stock' => $stock,
            'safety_stock_limit' => 10,
            'price' => $price,
            'unit' => 'sak',
        ]);
    }

    public function test_kasir_melakukan_transaksi_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(50);

        $response = $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ]);

        $response->assertRedirect();

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertSame($user->id, $transaction->user_id);
        $this->assertSame('cash', $transaction->payment_method);
        $this->assertSame('diambil', $transaction->delivery_type->value);
        $this->assertSame('425000.00', $transaction->total_price);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-\d{6}$/', $transaction->invoice_number);

        $detail = $transaction->details()->first();
        $this->assertSame($product->id, $detail->product_id);
        $this->assertSame(5, $detail->quantity);
        $this->assertSame('85000.00', $detail->price);
        $this->assertSame('425000.00', $detail->subtotal);

        $product->refresh();
        $this->assertSame(45, $product->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 5,
            'stock_before' => 50,
            'stock_after' => 45,
        ]);

        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_transaksi_dikirim_membuat_delivery_pending(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1, Sawargi',
        ])->assertRedirect();

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);

        $this->assertDatabaseHas('deliveries', [
            'transaction_id' => $transaction->id,
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1, Sawargi',
            'status' => 'pending',
        ]);

        $product->refresh();
        $this->assertSame(8, $product->stock);
    }

    public function test_transaksi_ditolak_jika_stok_tidak_cukup(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(2);

        $response = $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('tidak mencukupi', (string) session('error'));

        $product->refresh();
        $this->assertSame(2, $product->stock);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_transaksi_dikirim_wajib_mengisi_alamat(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->assertTrue(session('errors')->has('recipient_name'));
        $this->assertTrue(session('errors')->has('delivery_address'));
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transaksi_ditolak_jika_pembayaran_bukan_cash(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'e_wallet',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->assertTrue(session('errors')->has('payment_method'));
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_kasir_tidak_bisa_melihat_transaksi_user_lain(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);
        $other = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($other)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($kasir)
            ->get("/transactions/{$transaction->id}")
            ->assertForbidden();
    }

    public function test_kasir_menandai_transaksi_diambil_sudah_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertNull($transaction->picked_up_at);

        $this->actingAs($user)
            ->post("/transactions/{$transaction->id}/picked-up")
            ->assertRedirect();

        $transaction->refresh();
        $this->assertNotNull($transaction->picked_up_at);
        $this->assertTrue($transaction->isPickedUp());
    }

    public function test_kasir_tidak_bisa_menandai_transaksi_kasir_lain(): void
    {
        $kasir1 = User::factory()->create(['role' => Role::Kasir]);
        $kasir2 = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($kasir1)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($kasir2)
            ->post("/transactions/{$transaction->id}/picked-up")
            ->assertForbidden();
    }

    public function test_transaksi_dikirim_tidak_bisa_ditandai_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1, Sawargi',
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($user)
            ->post("/transactions/{$transaction->id}/picked-up")
            ->assertRedirect();

        $this->assertStringContainsString('diambil di toko', (string) session('error'));
        $transaction->refresh();
        $this->assertNull($transaction->picked_up_at);
    }

    public function test_halaman_detail_diambil_menampilkan_status_belum_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->makeProduct(10);

        $this->actingAs($user)->post('/transactions', [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($user)
            ->get("/transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee('Belum Diambil')
            ->assertSee('Tandai Sudah Diambil');
    }

    public function test_pos_menampilkan_error_validasi_saat_keranjang_kosong(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);

        $this->actingAs($user)
            ->post('/transactions', [
                'payment_method' => 'cash',
                'delivery_type' => 'diambil',
                'items' => [],
            ])
            ->assertRedirect();

        $this->assertTrue(session('errors')->has('items'));

        $this->withViewErrors(['items' => 'Minimal satu produk dipilih.']);

        $this->actingAs($user)
            ->view('transactions.create', ['products' => collect()])
            ->assertSee('Transaksi tidak dapat diproses')
            ->assertSee('Minimal satu produk dipilih.');
    }
}
