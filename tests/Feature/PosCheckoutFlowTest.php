<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $category = Category::create(['name' => 'Semen']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Semen Uji',
            'stock' => 20,
            'safety_stock_limit' => 5,
            'price' => 85000,
            'unit' => 'sak',
        ]);
    }

    public function test_checkout_diambil_menampilkan_struk_dan_otomatis_cetak(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'picked_up' => '0',
            'recipient_name' => '',
            'delivery_address' => '',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $transaction = Transaction::first();

        $response->assertRedirect(route('transactions.show', ['transaction' => $transaction, 'print' => 1]));

        $this->actingAs($user)
            ->get(route('transactions.show', ['transaction' => $transaction, 'print' => 1]))
            ->assertOk()
            ->assertSee('KAS-SAWARGI')
            ->assertSee('Diambil di Toko')
            ->assertSee('Status Ambil: Belum Diambil');
    }

    public function test_checkout_diambil_bisa_langsung_tandai_sudah_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'picked_up' => '1',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->assertNotNull(Transaction::first()->picked_up_at);

        $this->actingAs($user)
            ->get(route('transactions.show', Transaction::first()))
            ->assertOk()
            ->assertSee('Status Ambil: Sudah Diambil');
    }

    public function test_owner_melihat_detail_transaksi_dengan_tombol_kembali_ke_dashboard(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->makeTransaction();

        $html = $this->actingAs($owner)
            ->get(route('transactions.show', Transaction::first()))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="'.route('dashboard').'"', $html);
        $this->assertStringNotContainsString('href="'.route('transactions.index').'"', $html);
    }

    private function makeTransaction(): Transaction
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        return Transaction::first();
    }

    public function test_checkout_diambil_tanpa_centang_belum_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->assertNull(Transaction::first()->picked_up_at);
    }

    public function test_checkout_dikirim_wajib_nama_penerima_dan_alamat(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'dikirim',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors(['recipient_name', 'delivery_address']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_checkout_menerima_metode_pembayaran_non_tunai(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        foreach (['transfer', 'bon'] as $method) {
            $this->actingAs($user)->post(route('transactions.store'), [
                'payment_method' => $method,
                'delivery_type' => 'diambil',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])->assertRedirect();

            $this->assertSame($method, Transaction::latest('id')->first()->payment_method);
        }

        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_checkout_menolak_metode_qris(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'qris',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_checkout_tunai_ditolak_jika_uang_dibayar_kurang(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'paid_amount' => 1000,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_checkout_menyimpan_catatan_opsional(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'transfer',
            'delivery_type' => 'diambil',
            'notes' => 'Transfer BCA a.n. Budi ref 12345',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->assertSame('Transfer BCA a.n. Budi ref 12345', Transaction::first()->notes);
    }

    public function test_checkout_tanpa_catatan_notes_null(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'transfer',
            'delivery_type' => 'diambil',
            'notes' => '',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->assertNull(Transaction::first()->notes);
    }

    public function test_halaman_pos_menampilkan_pengingat_transfer_dan_catatan(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $this->product();

        $this->actingAs($user)->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('mutasi rekening toko', false)
            ->assertSee('transaction-notes', false)
            ->assertSee('Catatan')
            ->assertSee('transfer-notice', false);
    }

    public function test_halaman_pos_menampilkan_ringkasan_pembayaran(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $this->product();

        $this->actingAs($user)->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('Hapus Semua')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Transfer')
            ->assertDontSee('QRIS')
            ->assertSee('Bon/Kredit')
            ->assertSee('Uang Dibayar')
            ->assertSee('Uang Kembalian')
            ->assertSee('Total Bayar')
            ->assertSee('10.000')
            ->assertSee('Stok di keranjang penuh')
            ->assertSee('pos-stock', false)
            ->assertSee('data-stock', false)
            ->assertSee('pos-full-overlay', false);
    }

    public function test_halaman_pos_menampilkan_panduan_bon_dan_placeholder_kontekstual(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $this->product();

        $this->actingAs($user)->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('bon-notice', false)
            ->assertSee('Transaksi dicatat sebagai bon/kredit')
            ->assertSee('Bon Pak Haji Ujang', false)
            ->assertSee('pembayaran tunai diterima langsung', false);
    }

    public function test_riwayat_menampilkan_status_bon_belum_lunas_dan_transaksi_lunas(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'notes' => 'Bon Pak Haji Ujang, pelunasan tgl 15',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'transfer',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->actingAs($user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Bon/Kredit')
            ->assertSee('Belum Lunas')
            ->assertSee('Transfer')
            ->assertSee('badge badge-success', false)
            ->assertSee('badge badge-warning', false);
    }

    public function test_bon_diambil_tetap_bisa_ditandai_sudah_diambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'notes' => 'Bon Pak Haji Ujang (mandor), pelunasan tgl 15',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::latest('id')->first();

        $this->actingAs($user)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Catatan Bon / Peminjam')
            ->assertSee('Bon Pak Haji Ujang (mandor)')
            ->assertSee('Belum Diambil')
            ->assertSee('Penyerahan barang tidak mengubah status pembayaran bon')
            ->assertSee('Tandai Sudah Diambil');

        $this->actingAs($user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Tandai diambil')
            ->assertSee('Belum Diambil')
            ->assertSee('Belum Lunas');

        $this->actingAs($user)->post(route('transactions.mark-picked-up', $transaction))->assertRedirect();

        $transaction->refresh();

        $this->assertNotNull($transaction->picked_up_at);
        $this->assertSame('bon', $transaction->payment_method);

        $this->actingAs($user)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Barang sudah diambil pada')
            ->assertSee('Sudah Diambil')
            ->assertSee('Belum Lunas')
            ->assertDontSee('Tandai Sudah Diambil');

        $this->actingAs($user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Sudah Diambil')
            ->assertSee('Belum Lunas')
            ->assertDontSee('Tandai diambil');
    }

    public function test_owner_melihat_catatan_bon_dan_status_ambil_pada_detail(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);
        $owner = User::factory()->create(['role' => Role::Owner]);
        $product = $this->product();

        $this->actingAs($kasir)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'notes' => 'Bon Pak Haji Ujang (mandor), pelunasan tgl 15',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->actingAs($owner)->get(route('transactions.show', Transaction::first()))
            ->assertOk()
            ->assertSee('Catatan Bon / Peminjam')
            ->assertSee('Bon Pak Haji Ujang (mandor)')
            ->assertSee('Belum Lunas')
            ->assertSee('Status Ambil di Toko')
            ->assertSee('Belum Diambil')
            ->assertDontSee('Tandai Sudah Diambil');
    }

    public function test_bon_bisa_ditandai_lunas_tanpa_mengubah_status_ambil(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'notes' => 'Bon Pak Haji Ujang (mandor), pelunasan tgl 15',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->assertFalse($transaction->isPaid());
        $this->assertNull($transaction->picked_up_at);

        $this->actingAs($user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Tandai Lunas')
            ->assertSee('Belum Lunas');

        $this->actingAs($user)->post(route('transactions.mark-paid', $transaction))->assertRedirect();

        $transaction->refresh();

        $this->assertTrue($transaction->isPaid());
        $this->assertNotNull($transaction->paid_at);
        $this->assertSame($user->id, $transaction->paid_by);
        $this->assertNull($transaction->picked_up_at);

        $this->actingAs($user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Tandai Lunas')
            ->assertSee('badge badge-success', false);

        $this->actingAs($user)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Dilunasi')
            ->assertSee('Bon sudah lunas; status pengambilan barang tetap dicatat terpisah')
            ->assertSee('Tandai Sudah Diambil');

        $this->actingAs($user)->post(route('transactions.mark-picked-up', $transaction))->assertRedirect();

        $this->assertNotNull($transaction->fresh()->picked_up_at);
    }

    public function test_owner_bisa_menandai_bon_lunas(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);
        $owner = User::factory()->create(['role' => Role::Owner]);
        $product = $this->product();

        $this->actingAs($kasir)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($owner)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Tandai Lunas');

        $this->actingAs($owner)->post(route('transactions.mark-paid', $transaction))->assertRedirect();

        $transaction->refresh();

        $this->assertTrue($transaction->isPaid());
        $this->assertSame($owner->id, $transaction->paid_by);
    }

    public function test_transaksi_non_bon_tidak_bisa_ditandai_lunas(): void
    {
        $user = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($user)->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->assertNotNull($transaction->paid_at);

        $this->actingAs($user)->post(route('transactions.mark-paid', $transaction))
            ->assertSessionHas('error');

        $this->assertSame($transaction->paid_at->toDateTimeString(), $transaction->fresh()->paid_at->toDateTimeString());
    }

    public function test_kasir_lain_tidak_bisa_menandai_bon_lunas(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);
        $kasirLain = User::factory()->create(['role' => Role::Kasir]);
        $product = $this->product();

        $this->actingAs($kasir)->post(route('transactions.store'), [
            'payment_method' => 'bon',
            'delivery_type' => 'diambil',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::first();

        $this->actingAs($kasirLain)->post(route('transactions.mark-paid', $transaction))
            ->assertForbidden();

        $this->assertFalse($transaction->fresh()->isPaid());
    }
}
