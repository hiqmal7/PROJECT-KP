<?php

namespace Tests\Feature;

use App\Enums\DeliveryType;
use App\Enums\Role;
use App\Models\DamagedItem;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_data_awal(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('categories', 10);
        $this->assertDatabaseCount('suppliers', 5);
        $this->assertDatabaseCount('products', 12);

        $this->assertDatabaseHas('users', ['email' => 'owner@example.com', 'role' => Role::Owner->value]);
        $this->assertDatabaseHas('users', ['email' => 'kasir@example.com', 'role' => Role::Kasir->value]);
        $this->assertDatabaseHas('users', ['email' => 'pramuniaga@example.com', 'role' => Role::Pramuniaga->value]);

        $this->assertTrue(User::where('email', 'owner@example.com')->first()->role === Role::Owner);
        $this->assertTrue(auth()->attempt(['email' => 'kasir@example.com', 'password' => 'password']));

        $this->assertDatabaseHas('products', ['name' => 'Semen Gresik 50kg', 'stock' => 120]);
        $this->assertGreaterThanOrEqual(1, Product::criticalStock()->count());
        $this->assertSame('sak', Product::where('name', 'Semen Gresik 50kg')->value('unit'));
        $this->assertSame(0, Product::whereNull('supplier_id')->count());

        $kayuSupplier = Supplier::where('name', 'PT Kayu Sejahtera')->value('id');
        $udSupplier = Supplier::where('name', 'UD Bahan Bangunan Jaya')->value('id');

        $this->assertSame($kayuSupplier, Product::where('name', 'Kayu Usuk 4x6x400cm')->value('supplier_id'));
        $this->assertSame($udSupplier, Product::where('name', 'Genteng Metal')->value('supplier_id'));
    }

    public function test_seeder_mengisi_data_operasional_per_peran(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(4, StockIn::count());
        $this->assertGreaterThanOrEqual(7, Transaction::count());
        $this->assertGreaterThanOrEqual(3, DamagedItem::count());
        $this->assertGreaterThanOrEqual(3, Delivery::count());

        $this->assertSame(0, Transaction::whereNull('user_id')->count());
        $this->assertSame(
            0,
            Transaction::where('delivery_type', DeliveryType::Dikirim->value)
                ->whereDoesntHave('delivery')
                ->count(),
        );

        $this->assertDatabaseHas('products', ['name' => 'Semen Tiga Roda 50kg', 'stock' => 8]);
        $this->assertDatabaseHas('products', ['name' => 'Bata Merah', 'stock' => 5000]);
        $this->assertDatabaseHas('products', ['name' => 'Cat Tembok Avitex 25kg', 'stock' => 5, 'damaged_stock' => 2]);
        $this->assertDatabaseHas('products', ['name' => 'Genteng Metal', 'stock' => 12]);

        $this->assertGreaterThan(
            0,
            Transaction::whereDate('created_at', now()->toDateString())->count(),
            'Harus ada transaksi hari ini untuk demo dashboard.',
        );
    }

    public function test_seeder_tidak_menduplikasi_data_operasional(): void
    {
        $this->seed();
        $before = [
            'transactions' => Transaction::count(),
            'stock_ins' => StockIn::count(),
            'damaged' => DamagedItem::count(),
        ];

        $this->seed();

        $this->assertSame($before['transactions'], Transaction::count());
        $this->assertSame($before['stock_ins'], StockIn::count());
        $this->assertSame($before['damaged'], DamagedItem::count());
    }
}
