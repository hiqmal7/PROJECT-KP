<?php

namespace Database\Seeders;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\DamagedItem;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockInDetail;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedUsers();
        $this->seedCategories();
        $this->seedSuppliers();
        $this->seedProducts();

        // Data operasional hanya dibuat sekali agar re-seed tidak menduplikasi.
        if (Transaction::count() === 0) {
            Product::query()->update(['stock' => 0, 'damaged_stock' => 0]);

            $this->seedStockIns();
            $this->seedTransactions();
            $this->seedDamagedItems();
        }
    }

    private function seedUsers(): void
    {
        $users = [
            ['name' => 'Owner', 'email' => 'owner@example.com', 'role' => Role::Owner],
            ['name' => 'Kasir', 'email' => 'kasir@example.com', 'role' => Role::Kasir],
            ['name' => 'Pramuniaga', 'email' => 'pramuniaga@example.com', 'role' => Role::Pramuniaga],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => 'password',
                    'role' => $user['role'],
                ],
            );
        }
    }

    private function seedCategories(): void
    {
        $categories = [
            'Semen',
            'Bata & Batako',
            'Besi & Baja',
            'Cat',
            'Kayu',
            'Pipa & PVC',
            'Listrik',
            'Baut & Paku',
            'Atap',
            'Peralatan',
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['name' => $category]);
        }
    }

    private function seedSuppliers(): void
    {
        $suppliers = [
            ['name' => 'PT Semen Nusantara', 'phone' => '0812-0000-0001', 'address' => 'Jl. Industri No. 1, Jakarta'],
            ['name' => 'UD Bahan Bangunan Jaya', 'phone' => '0812-0000-0002', 'address' => 'Jl. Raya Bogor Km 25, Depok'],
            ['name' => 'CV Besi Abadi', 'phone' => '0812-0000-0003', 'address' => 'Jl. Logam No. 8, Bekasi'],
            ['name' => 'PT Cat Warna Prima', 'phone' => '0812-0000-0004', 'address' => 'Jl. Kimia No. 12, Tangerang'],
            ['name' => 'PT Kayu Sejahtera', 'phone' => '0812-0000-0005', 'address' => 'Jl. Rimba No. 5, Bogor'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['name' => $supplier['name']], $supplier);
        }
    }

    /**
     * Katalog produk. Stok awal 0 — stok akhir dibangun lewat barang masuk,
     * transaksi penjualan, dan catatan rusak/hilang agar konsisten dengan mutasi.
     */
    private function seedProducts(): void
    {
        $products = [
            ['name' => 'Semen Gresik 50kg', 'category' => 'Semen', 'safety_stock_limit' => 30, 'price' => 65000, 'unit' => 'sak'],
            ['name' => 'Semen Tiga Roda 50kg', 'category' => 'Semen', 'safety_stock_limit' => 25, 'price' => 68000, 'unit' => 'sak'],
            ['name' => 'Bata Merah', 'category' => 'Bata & Batako', 'safety_stock_limit' => 1000, 'price' => 800, 'unit' => 'buah'],
            ['name' => 'Batako Press', 'category' => 'Bata & Batako', 'safety_stock_limit' => 200, 'price' => 3000, 'unit' => 'buah'],
            ['name' => 'Besi Beton 10mm (12m)', 'category' => 'Besi & Baja', 'safety_stock_limit' => 20, 'price' => 85000, 'unit' => 'batang'],
            ['name' => 'Cat Tembok Avitex 25kg', 'category' => 'Cat', 'safety_stock_limit' => 10, 'price' => 750000, 'unit' => 'galon'],
            ['name' => 'Kayu Usuk 4x6x400cm', 'category' => 'Kayu', 'safety_stock_limit' => 40, 'price' => 52000, 'unit' => 'batang'],
            ['name' => 'Pipa PVC 4 inch', 'category' => 'Pipa & PVC', 'safety_stock_limit' => 50, 'price' => 45000, 'unit' => 'batang'],
            ['name' => 'Kabel NYM 2x1,5mm (50m)', 'category' => 'Listrik', 'safety_stock_limit' => 10, 'price' => 420000, 'unit' => 'rol'],
            ['name' => 'Paku 7cm', 'category' => 'Baut & Paku', 'safety_stock_limit' => 300, 'price' => 15000, 'unit' => 'kg'],
            ['name' => 'Genteng Metal', 'category' => 'Atap', 'safety_stock_limit' => 40, 'price' => 38000, 'unit' => 'lembar'],
            ['name' => 'Sekop Galvanis', 'category' => 'Peralatan', 'safety_stock_limit' => 15, 'price' => 75000, 'unit' => 'buah'],
        ];

        foreach ($products as $product) {
            $category = Category::where('name', $product['category'])->firstOrFail();
            $supplier = Supplier::where('name', $this->supplierForCategory($product['category']))->firstOrFail();

            $model = Product::firstOrCreate(
                ['name' => $product['name']],
                [
                    'category_id' => $category->id,
                    'supplier_id' => $supplier->id,
                    'stock' => 0,
                    'damaged_stock' => 0,
                    'safety_stock_limit' => $product['safety_stock_limit'],
                    'minimum_stock' => $product['safety_stock_limit'],
                    'price' => $product['price'],
                    'unit' => $product['unit'],
                    'is_active' => true,
                ],
            );

            // Perbarui metadata tanpa menyentuh stok yang sudah dibangun operasi.
            $model->fill([
                'category_id' => $category->id,
                'supplier_id' => $supplier->id,
                'safety_stock_limit' => $product['safety_stock_limit'],
                'minimum_stock' => $product['safety_stock_limit'],
                'price' => $product['price'],
                'unit' => $product['unit'],
            ])->save();
        }
    }

    // =========================================================
    // PRAMUNIAGA — Barang masuk + mutasi stok in
    // =========================================================
    private function seedStockIns(): void
    {
        $pramuniaga = User::where('role', Role::Pramuniaga)->firstOrFail();

        $batches = [
            [
                'daysAgo' => 8,
                'items' => [
                    ['name' => 'Semen Gresik 50kg', 'qty' => 150],
                    ['name' => 'Bata Merah', 'qty' => 5500],
                    ['name' => 'Paku 7cm', 'qty' => 1200],
                ],
            ],
            [
                'daysAgo' => 5,
                'items' => [
                    ['name' => 'Semen Tiga Roda 50kg', 'qty' => 30],
                    ['name' => 'Cat Tembok Avitex 25kg', 'qty' => 12],
                    ['name' => 'Genteng Metal', 'qty' => 40],
                ],
            ],
            [
                'daysAgo' => 3,
                'items' => [
                    ['name' => 'Besi Beton 10mm (12m)', 'qty' => 80],
                    ['name' => 'Kayu Usuk 4x6x400cm', 'qty' => 200],
                    ['name' => 'Pipa PVC 4 inch', 'qty' => 250],
                    ['name' => 'Batako Press', 'qty' => 60],
                ],
            ],
            [
                'daysAgo' => 2,
                'items' => [
                    ['name' => 'Kabel NYM 2x1,5mm (50m)', 'qty' => 40],
                    ['name' => 'Sekop Galvanis', 'qty' => 60],
                ],
            ],
        ];

        $seqByDay = [];

        foreach ($batches as $batch) {
            $when = now()->subDays($batch['daysAgo'])->setTime(9, 0);
            $dayKey = $when->format('Ymd');
            $seqByDay[$dayKey] = ($seqByDay[$dayKey] ?? 0) + 1;

            $firstProduct = Product::where('name', $batch['items'][0]['name'])->firstOrFail();

            $stockIn = new StockIn([
                'supplier_id' => $firstProduct->supplier_id,
                'user_id' => $pramuniaga->id,
                'invoice_number' => sprintf('SI-%s-%06d', $dayKey, $seqByDay[$dayKey]),
                'total_items' => 0,
            ]);
            $stockIn->created_at = $when;
            $stockIn->updated_at = $when;
            $stockIn->save();

            $totalItems = 0;

            foreach ($batch['items'] as $item) {
                $product = Product::where('name', $item['name'])->firstOrFail();
                $qty = (int) $item['qty'];
                $totalItems += $qty;

                $detail = new StockInDetail([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                    'subtotal' => round($qty * (float) $product->price, 2),
                ]);
                $detail->created_at = $when;
                $detail->updated_at = $when;
                $detail->save();

                $before = (int) $product->stock;
                $after = $before + $qty;
                $product->stock = $after;
                $product->save();

                $movement = new StockMovement([
                    'product_id' => $product->id,
                    'user_id' => $pramuniaga->id,
                    'type' => StockMovementType::In,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference_type' => $detail->getMorphClass(),
                    'reference_id' => $detail->id,
                    'note' => 'Barang masuk supplier',
                ]);
                $movement->created_at = $when;
                $movement->updated_at = $when;
                $movement->save();
            }

            $stockIn->total_items = $totalItems;
            $stockIn->save();
        }
    }

    // =========================================================
    // KASIR — Transaksi POS + pengiriman
    // =========================================================
    private function seedTransactions(): void
    {
        $kasir = User::where('role', Role::Kasir)->firstOrFail();

        $sales = [
            [
                'daysAgo' => 7,
                'hour' => 10,
                'payment' => 'cash',
                'delivery' => DeliveryType::Dikirim,
                'deliveryStatus' => DeliveryStatus::Pending,
                'recipient' => 'Bu Rina',
                'address' => 'Jl. Melati No. 12, Sawargi',
                'pickedUp' => false,
                'items' => [
                    ['name' => 'Semen Gresik 50kg', 'qty' => 10],
                    ['name' => 'Bata Merah', 'qty' => 200],
                    ['name' => 'Paku 7cm', 'qty' => 100],
                ],
            ],
            [
                'daysAgo' => 6,
                'hour' => 11,
                'payment' => 'transfer',
                'delivery' => DeliveryType::Diambil,
                'pickedUp' => true,
                'items' => [
                    ['name' => 'Semen Gresik 50kg', 'qty' => 10],
                    ['name' => 'Bata Merah', 'qty' => 200],
                    ['name' => 'Paku 7cm', 'qty' => 50],
                ],
            ],
            [
                'daysAgo' => 5,
                'hour' => 14,
                'payment' => 'transfer',
                'delivery' => DeliveryType::Dikirim,
                'deliveryStatus' => DeliveryStatus::Selesai,
                'recipient' => 'Pak Hendra',
                'address' => 'Kp. Cibiru RT 03/07, Bandung',
                'driver' => 'Pak Asep',
                'pickedUp' => false,
                'items' => [
                    ['name' => 'Semen Tiga Roda 50kg', 'qty' => 10],
                    ['name' => 'Cat Tembok Avitex 25kg', 'qty' => 5],
                    ['name' => 'Genteng Metal', 'qty' => 10],
                ],
            ],
            [
                'daysAgo' => 4,
                'hour' => 9,
                'payment' => 'cash',
                'delivery' => DeliveryType::Diambil,
                'pickedUp' => false,
                'items' => [
                    ['name' => 'Semen Gresik 50kg', 'qty' => 10],
                    ['name' => 'Semen Tiga Roda 50kg', 'qty' => 5],
                    ['name' => 'Batako Press', 'qty' => 20],
                    ['name' => 'Genteng Metal', 'qty' => 15],
                ],
            ],
            [
                'daysAgo' => 3,
                'hour' => 15,
                'payment' => 'bon',
                'delivery' => DeliveryType::Dikirim,
                'deliveryStatus' => DeliveryStatus::Dikirim,
                'recipient' => 'Toko Maju Jaya',
                'address' => 'Jl. Raya Soreang KM 12, Bandung',
                'driver' => 'Pak Dedi',
                'pickedUp' => false,
                'items' => [
                    ['name' => 'Besi Beton 10mm (12m)', 'qty' => 20],
                    ['name' => 'Kayu Usuk 4x6x400cm', 'qty' => 50],
                    ['name' => 'Pipa PVC 4 inch', 'qty' => 50],
                ],
            ],
            [
                'daysAgo' => 2,
                'hour' => 13,
                'payment' => 'cash',
                'delivery' => DeliveryType::Dikirim,
                'deliveryStatus' => DeliveryStatus::Diproses,
                'recipient' => 'Bu Sari',
                'address' => 'Jl. Kenanga No. 4, Cimahi',
                'driver' => 'Pak Asep',
                'pickedUp' => false,
                'items' => [
                    ['name' => 'Kabel NYM 2x1,5mm (50m)', 'qty' => 15],
                    ['name' => 'Sekop Galvanis', 'qty' => 15],
                    ['name' => 'Semen Tiga Roda 50kg', 'qty' => 5],
                ],
            ],
            [
                'daysAgo' => 0,
                'hour' => 10,
                'payment' => 'cash',
                'delivery' => DeliveryType::Diambil,
                'pickedUp' => true,
                'items' => [
                    ['name' => 'Bata Merah', 'qty' => 100],
                    ['name' => 'Paku 7cm', 'qty' => 50],
                ],
            ],
        ];

        $seqByDay = [];

        foreach ($sales as $sale) {
            $when = now()->subDays($sale['daysAgo'])->setTime($sale['hour'], 0);
            $dayKey = $when->format('Ymd');
            $seqByDay[$dayKey] = ($seqByDay[$dayKey] ?? 0) + 1;

            $transaction = new Transaction([
                'user_id' => $kasir->id,
                'invoice_number' => sprintf('INV-%s-%06d', $dayKey, $seqByDay[$dayKey]),
                'total_price' => 0,
                'payment_method' => $sale['payment'],
                'paid_at' => $sale['payment'] === 'bon' ? null : $when,
                'paid_by' => $sale['payment'] === 'bon' ? null : $kasir->id,
                'delivery_type' => $sale['delivery'],
            ]);
            $transaction->created_at = $when;
            $transaction->updated_at = $when;
            $transaction->save();

            $total = 0;

            foreach ($sale['items'] as $item) {
                $product = Product::where('name', $item['name'])->firstOrFail();
                $qty = (int) $item['qty'];
                $subtotal = $qty * (float) $product->price;
                $total += $subtotal;

                $detail = new TransactionDetail([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                    'subtotal' => round($subtotal, 2),
                ]);
                $detail->created_at = $when;
                $detail->updated_at = $when;
                $detail->save();

                $before = (int) $product->stock;

                if ($before < $qty) {
                    throw new \RuntimeException("Stok demo tidak mencukupi untuk {$product->name} (sisa {$before}, butuh {$qty}).");
                }

                $after = $before - $qty;
                $product->stock = $after;
                $product->save();

                $movement = new StockMovement([
                    'product_id' => $product->id,
                    'user_id' => $kasir->id,
                    'type' => StockMovementType::Out,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference_type' => $detail->getMorphClass(),
                    'reference_id' => $detail->id,
                ]);
                $movement->created_at = $when;
                $movement->updated_at = $when;
                $movement->save();
            }

            $transaction->total_price = round($total, 2);
            $transaction->save();

            if ($sale['delivery'] === DeliveryType::Dikirim) {
                $delivery = new Delivery([
                    'transaction_id' => $transaction->id,
                    'recipient_name' => $sale['recipient'],
                    'delivery_address' => $sale['address'],
                    'driver_name' => $sale['driver'] ?? null,
                    'status' => $sale['deliveryStatus'] ?? DeliveryStatus::Pending,
                ]);
                $delivery->created_at = $when;
                $delivery->updated_at = $when;
                $delivery->save();
            }

            if (! empty($sale['pickedUp'])) {
                $transaction->picked_up_at = $when->copy()->addHour();
                $transaction->save();
            }
        }
    }

    // =========================================================
    // PRAMUNIAGA — Barang rusak / hilang
    // =========================================================
    private function seedDamagedItems(): void
    {
        $pramuniaga = User::where('role', Role::Pramuniaga)->firstOrFail();

        $records = [
            [
                'daysAgo' => 4,
                'hour' => 16,
                'name' => 'Cat Tembok Avitex 25kg',
                'qty' => 2,
                'type' => StockMovementType::Rusak,
                'notes' => 'Kaleng penyok dan bocor saat bongkar di gudang.',
            ],
            [
                'daysAgo' => 1,
                'hour' => 11,
                'name' => 'Semen Tiga Roda 50kg',
                'qty' => 2,
                'type' => StockMovementType::Hilang,
                'notes' => 'Selisih stok opname, barang tidak ditemukan fisiknya.',
            ],
            [
                'daysAgo' => 1,
                'hour' => 15,
                'name' => 'Genteng Metal',
                'qty' => 3,
                'type' => StockMovementType::Rusak,
                'notes' => 'Lemas karena tertimpa material saat penyimpanan.',
            ],
        ];

        foreach ($records as $record) {
            $when = now()->subDays($record['daysAgo'])->setTime($record['hour'], 0);
            $product = Product::where('name', $record['name'])->firstOrFail();
            $qty = (int) $record['qty'];

            $before = (int) $product->stock;

            if ($before < $qty) {
                throw new \RuntimeException("Stok demo tidak mencukupi untuk catatan rusak {$product->name}.");
            }

            $after = $before - $qty;
            $product->stock = $after;

            if ($record['type'] === StockMovementType::Rusak) {
                $product->damaged_stock = (int) $product->damaged_stock + $qty;
            }

            $product->save();

            $movement = new StockMovement([
                'product_id' => $product->id,
                'user_id' => $pramuniaga->id,
                'type' => $record['type'],
                'quantity' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $record['notes'],
            ]);
            $movement->created_at = $when;
            $movement->updated_at = $when;
            $movement->save();

            $damaged = new DamagedItem([
                'product_id' => $product->id,
                'user_id' => $pramuniaga->id,
                'stock_movement_id' => $movement->id,
                'type' => $record['type'],
                'quantity' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => $record['notes'],
            ]);
            $damaged->created_at = $when;
            $damaged->updated_at = $when;
            $damaged->save();
        }
    }

    private function supplierForCategory(string $category): string
    {
        return match ($category) {
            'Semen' => 'PT Semen Nusantara',
            'Besi & Baja' => 'CV Besi Abadi',
            'Cat' => 'PT Cat Warna Prima',
            'Kayu' => 'PT Kayu Sejahtera',
            default => 'UD Bahan Bangunan Jaya',
        };
    }
}
