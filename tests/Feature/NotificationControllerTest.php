<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\DamagedItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::create(['name' => 'Kategori '.uniqid()])->id,
            'supplier_id' => Supplier::create(['name' => 'Supplier '.uniqid()])->id,
            'name' => 'Produk '.uniqid(),
            'stock' => 10,
            'safety_stock_limit' => 5,
            'minimum_stock' => 0,
            'price' => 1000,
            'unit' => 'pcs',
        ], $attributes));
    }

    public function test_owner_mendapatkan_data_notifikasi(): void
    {
        $response = $this->actingAs($this->user('owner'))->getJson('/notifications');

        $response
            ->assertOk()
            ->assertJsonStructure(['total', 'low_stock', 'damaged_recent', 'activity']);
    }

    public function test_kasir_dan_pramuniaga_dilarang_mengakses_notifikasi(): void
    {
        $this->actingAs($this->user('kasir'))->getJson('/notifications')->assertForbidden();
        $this->actingAs($this->user('pramuniaga'))->getJson('/notifications')->assertForbidden();
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/notifications')->assertRedirect(route('login'));
    }

    public function test_sistem_kosong_menghasilkan_total_nol(): void
    {
        $response = $this->actingAs($this->user('owner'))->getJson('/notifications');

        $response->assertOk()->assertJson([
            'total' => 0,
            'low_stock' => [],
            'damaged_recent' => [],
            'activity' => [],
        ]);
    }

    public function test_produk_stok_menipis_muncul_di_notifikasi(): void
    {
        $this->product(['name' => 'Semen Menipis', 'stock' => 3, 'minimum_stock' => 5]);
        $this->product(['name' => 'Aman Jaya', 'stock' => 50, 'minimum_stock' => 5]);

        $response = $this->actingAs($this->user('owner'))->getJson('/notifications');

        $response->assertOk();
        $this->assertSame('Semen Menipis', $response->json('low_stock.0.title'));
        $this->assertCount(1, $response->json('low_stock'));
        $this->assertSame('low:'.$response->json('low_stock.0.id'), $response->json('low_stock.0.key'));
        $this->assertGreaterThanOrEqual(1, $response->json('total'));
    }

    public function test_barang_rusak_terbaru_muncul_di_notifikasi(): void
    {
        $product = $this->product(['stock' => 10]);

        DamagedItem::create([
            'product_id' => $product->id,
            'user_id' => $this->user('pramuniaga')->id,
            'type' => StockMovementType::Rusak,
            'quantity' => 2,
            'stock_before' => 10,
            'stock_after' => 8,
            'notes' => 'Jatuh dari rak',
        ]);

        $response = $this->actingAs($this->user('owner'))->getJson('/notifications');

        $response->assertOk();
        $this->assertCount(1, $response->json('damaged_recent'));
        $this->assertStringContainsString('Rusak', $response->json('damaged_recent.0.title'));
        $this->assertSame('dmg:'.$response->json('damaged_recent.0.id'), $response->json('damaged_recent.0.key'));
    }

    public function test_owner_bisa_menghapus_notifikasi_per_item_secara_persisten(): void
    {
        $this->product(['name' => 'Stok Kritis', 'stock' => 1, 'minimum_stock' => 5]);
        $owner = $this->user('owner');

        $before = $this->actingAs($owner)->getJson('/notifications');
        $before->assertOk();
        $key = $before->json('low_stock.0.key');

        $this->actingAs($owner)
            ->deleteJson('/notifications/dismiss', ['key' => $key])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('notification_dismissals', [
            'user_id' => $owner->id,
            'key' => $key,
        ]);

        $after = $this->actingAs($owner)->getJson('/notifications');
        $after->assertOk();
        $this->assertCount(0, $after->json('low_stock'));
        $this->assertSame(0, $after->json('total'));
    }

    public function test_notifikasi_terhapus_tidak_muncul_lagi_setelah_muat_ulang(): void
    {
        $this->product(['name' => 'Stok Aman Hilang', 'stock' => 2, 'minimum_stock' => 9]);
        $owner = $this->user('owner');
        $key = $this->actingAs($owner)->getJson('/notifications')->json('low_stock.0.key');

        $this->actingAs($owner)->deleteJson('/notifications/dismiss', ['key' => $key])->assertOk();

        $reload = $this->actingAs($owner)->getJson('/notifications');
        $reload->assertOk()->assertJson(['total' => 0, 'low_stock' => []]);
    }

    public function test_kasir_dilarang_menghapus_notifikasi(): void
    {
        $this->actingAs($this->user('kasir'))
            ->deleteJson('/notifications/dismiss', ['key' => 'low:1'])
            ->assertForbidden();
    }

    public function test_kunci_notifikasi_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->user('owner'))
            ->deleteJson('/notifications/dismiss', ['key' => 'sembarangan'])
            ->assertUnprocessable();
    }

    public function test_owner_melihat_tombol_notifikasi_di_topbar(): void
    {
        $html = $this->actingAs($this->user('owner'))->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('notificationBell', $html);
        $this->assertStringContainsString('data-lucide="bell"', $html);
        $this->assertStringContainsString('bg-accent-600 px-1', $html);
        $this->assertStringNotContainsString('text-[11px] uppercase tracking-wide text-slate-500', $html);
        $this->assertStringNotContainsString('max-w-[160px] truncate text-sm font-medium text-ink-900', $html);
    }

    public function test_kasir_dan_pramuniaga_tetap_melihat_badge_role_di_topbar(): void
    {
        foreach (['kasir', 'pramuniaga'] as $role) {
            $html = $this->actingAs($this->user($role))->get('/dashboard')->assertOk()->getContent();

            $this->assertStringNotContainsString('notificationBell', $html);
            $this->assertStringContainsString('max-w-[160px] truncate text-sm font-medium text-ink-900', $html);
            $this->assertStringContainsString('text-[11px] uppercase tracking-wide text-slate-500', $html);
        }
    }
}
