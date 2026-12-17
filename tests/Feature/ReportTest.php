<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\ReportController;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->get('/reports/sales', [ReportController::class, 'salesReport'])->name('reports.sales');
        Route::middleware(['web', 'auth'])->get('/reports/inventory', [ReportController::class, 'inventoryReport'])->name('reports.inventory');
        Route::middleware(['web', 'auth'])->get('/reports/stock-movements', [ReportController::class, 'stockMovementReport'])->name('reports.stock-movements');
        Route::middleware(['web', 'auth'])->get('/reports/deliveries', [ReportController::class, 'deliveryReport'])->name('reports.deliveries');

        app('router')->getRoutes()->refreshNameLookups();
    }

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makeProduct(int $stock = 10, int $safety = 5): Product
    {
        $category = Category::create(['name' => 'Kategori Test '.uniqid()]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Test '.uniqid(),
            'stock' => $stock,
            'safety_stock_limit' => $safety,
            'minimum_stock' => $safety,
            'price' => 85000,
            'unit' => 'sak',
        ]);
    }

    private function makeTransaction(User $user, float $total = 100000): Transaction
    {
        return Transaction::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-TEST-'.uniqid(),
            'total_price' => $total,
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
        ]);
    }

    private function makeDelivery(User $user, string $status): Delivery
    {
        $transaction = $this->makeTransaction($user);

        return $transaction->delivery()->create([
            'recipient_name' => 'Budi',
            'delivery_address' => 'Jl. Merdeka No. 1',
            'status' => $status,
        ]);
    }

    private function makeMovement(Product $product, User $user, string $type): void
    {
        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => $type,
            'quantity' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
            'reference_type' => 'App\Models\StockInDetail',
            'reference_id' => 1,
        ]);
    }

    public function test_laporan_penjualan_dengan_filter_tanggal(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        $this->makeTransaction($cashier, 100000);
        $old = $this->makeTransaction($cashier, 25000);
        DB::table('transactions')->where('id', $old->id)->update(['created_at' => now()->subDays(5)]);

        $response = $this->actingAs($owner)
            ->get('/reports/sales?date_start='.now()->toDateString().'&date_end='.now()->toDateString());

        $response->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['transactions'] === 1 && (float) $summary['revenue'] === 100000.0)
            ->assertViewHas('dailySales', fn ($rows) => $rows->count() === 1);
    }

    public function test_laporan_ditolak_untuk_non_owner(): void
    {
        $cashier = $this->makeUser(Role::Kasir);

        $this->actingAs($cashier)->get('/reports/sales')->assertForbidden();
        $this->actingAs($cashier)->get('/reports/deliveries')->assertForbidden();
    }

    public function test_laporan_stok_menandai_produk_kritis(): void
    {
        $owner = $this->makeUser(Role::Owner);

        $safe = $this->makeProduct(20, 10);
        $critical = $this->makeProduct(5, 10);

        $response = $this->actingAs($owner)->get('/reports/inventory');

        $response->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 2)
            ->assertViewHas('criticalProducts', function ($criticalProducts) use ($safe, $critical) {
                return $criticalProducts->count() === 1
                    && $criticalProducts->contains('id', $critical->id)
                    && ! $criticalProducts->contains('id', $safe->id);
            });
    }

    public function test_laporan_mutasi_stok_filter_tipe(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $pramuniaga = $this->makeUser(Role::Pramuniaga);
        $product = $this->makeProduct();

        $this->makeMovement($product, $pramuniaga, 'in');
        $this->makeMovement($product, $pramuniaga, 'out');

        $response = $this->actingAs($owner)->get('/reports/stock-movements?type=in');

        $response->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 1 && $movements->first()->type->value === 'in');
    }

    public function test_laporan_pengiriman_filter_status(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        $pending = $this->makeDelivery($cashier, 'pending');
        $this->makeDelivery($cashier, 'selesai');

        $response = $this->actingAs($owner)->get('/reports/deliveries?status=pending');

        $response->assertOk()
            ->assertViewHas('deliveries', fn ($deliveries) => $deliveries->count() === 1 && $deliveries->first()->is($pending));
    }

    public function test_laporan_penjualan_paginasi_transaksi_tampil_bila_minimal_sepuluh_data(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        foreach (range(1, 9) as $index) {
            $this->makeTransaction($cashier, 100000 + $index);
        }

        $this->actingAs($owner)->get('/reports/sales')
            ->assertOk()
            ->assertDontSee('Navigasi Halaman', false);

        $this->makeTransaction($cashier, 100000);

        $this->actingAs($owner)->get('/reports/sales')
            ->assertOk()
            ->assertSee('Navigasi Halaman', false)
            ->assertSee('aria-label="Navigasi Halaman" class="no-print"', false);
    }

    public function test_laporan_penjualan_paginasi_rekap_harian_dan_nomor_urut_ikuti_offset(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        foreach (range(1, 11) as $index) {
            $transaction = $this->makeTransaction($cashier, 50000);
            DB::table('transactions')->where('id', $transaction->id)
                ->update(['created_at' => now()->subDays(11 - $index)]);
        }

        $this->actingAs($owner)->get('/reports/sales')
            ->assertOk()
            ->assertSee('Navigasi Halaman', false)
            ->assertViewHas('summary', fn ($summary) => $summary['transactions'] === 11)
            ->assertViewHas('dailySales', fn ($rows) => $rows->total() === 11);

        $this->actingAs($owner)->get('/reports/sales?daily_page=2')
            ->assertOk()
            ->assertViewHas('dailySales', fn ($rows) => $rows->currentPage() === 2 && $rows->firstItem() === 11 && $rows->count() === 1)
            ->assertViewHas('summary', fn ($summary) => $summary['transactions'] === 11)
            ->assertSee('>11</td>', false);
    }

    public function test_laporan_penjualan_nomor_transaksi_ikuti_offset_dan_ringkasan_tetap(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        foreach (range(1, 12) as $index) {
            $transaction = $this->makeTransaction($cashier, 100000 + $index);
            DB::table('transactions')->where('id', $transaction->id)
                ->update(['created_at' => now()->subSeconds(12 - $index)]);
        }

        $this->actingAs($owner)->get('/reports/sales')
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['transactions'] === 12)
            ->assertViewHas('transactions', fn ($rows) => $rows->count() === 10 && $rows->firstItem() === 1)
            ->assertDontSee('>11</td>', false);

        $this->actingAs($owner)->get('/reports/sales?page=2')
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['transactions'] === 12)
            ->assertViewHas('transactions', fn ($rows) => $rows->firstItem() === 11 && $rows->count() === 2)
            ->assertSee('>11</td>', false);
    }

    public function test_unduh_excel_laporan_dalam_format_xlsx_dengan_hak_akses_owner(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        $exports = [
            '/reports/sales/export' => 'laporan-penjualan.xlsx',
            '/reports/inventory/export' => 'laporan-stok.xlsx',
            '/reports/stock-movements/export' => 'laporan-mutasi-stok.xlsx',
            '/reports/deliveries/export' => 'laporan-pengiriman.xlsx',
        ];

        foreach ($exports as $uri => $filename) {
            $response = $this->actingAs($owner)->get($uri);

            $response->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->assertDownload($filename);

            $content = $response->streamedContent();
            $this->assertSame('PK', substr($content, 0, 2), $uri);

            $path = tempnam(sys_get_temp_dir(), 'xlsx');
            file_put_contents($path, $content);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path) === true, $uri);
            $this->assertNotFalse($zip->locateName('[Content_Types].xml'), $uri);
            $this->assertNotFalse($zip->locateName('xl/workbook.xml'), $uri);
            $this->assertNotFalse($zip->locateName('xl/styles.xml'), $uri);
            $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'), $uri);
            $zip->close();
            @unlink($path);

            $this->actingAs($cashier)->get($uri)->assertForbidden();
        }
    }

    public function test_unduh_excel_mengikuti_filter_laporan(): void
    {
        $owner = $this->makeUser(Role::Owner);
        $cashier = $this->makeUser(Role::Kasir);

        $today = $this->makeTransaction($cashier, 100000);
        $old = $this->makeTransaction($cashier, 25000);
        DB::table('transactions')->where('id', $old->id)->update(['created_at' => now()->subDays(5)]);

        $salesSheets = $this->sheetContents(
            $this->actingAs($owner)
                ->get('/reports/sales/export?date_start='.now()->toDateString().'&date_end='.now()->toDateString())
                ->assertOk()
                ->streamedContent()
        );

        $this->assertStringContainsString($today->invoice_number, $salesSheets);
        $this->assertStringNotContainsString($old->invoice_number, $salesSheets);

        $pending = $this->makeDelivery($cashier, 'pending');
        $selesai = $this->makeDelivery($cashier, 'selesai');

        $deliverySheets = $this->sheetContents(
            $this->actingAs($owner)
                ->get('/reports/deliveries/export?status=pending')
                ->assertOk()
                ->streamedContent()
        );

        $this->assertStringContainsString($pending->transaction->invoice_number, $deliverySheets);
        $this->assertStringNotContainsString($selesai->transaction->invoice_number, $deliverySheets);
    }

    private function sheetContents(string $xlsx): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $xlsx);

        $zip = new ZipArchive;
        $zip->open($path);

        $contents = '';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if (str_starts_with((string) $name, 'xl/worksheets/')) {
                $contents .= $zip->getFromIndex($i);
            }
        }

        $zip->close();
        @unlink($path);

        return $contents;
    }
}
