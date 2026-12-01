<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu produk memiliki satu supplier utama. Relasi ini dipakai untuk
     * memastikan barang masuk hanya berisi produk dari supplier terpilih.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('supplier_id')
                ->nullable()
                ->after('category_id')
                ->constrained()
                ->restrictOnDelete();
        });

        $this->backfillSuppliers();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });
    }

    /**
     * Isi supplier produk lama berdasarkan kategori umum yang sudah di-seed.
     * Produk dengan kategori lain tetap null dan dapat diatur lewat menu Produk.
     */
    private function backfillSuppliers(): void
    {
        $supplierByCategory = [
            'Semen' => 'PT Semen Nusantara',
            'Bata & Batako' => 'UD Bahan Bangunan Jaya',
            'Besi & Baja' => 'CV Besi Abadi',
            'Cat' => 'PT Cat Warna Prima',
            'Kayu' => 'PT Kayu Sejahtera',
            'Pipa & PVC' => 'UD Bahan Bangunan Jaya',
            'Listrik' => 'UD Bahan Bangunan Jaya',
            'Baut & Paku' => 'UD Bahan Bangunan Jaya',
            'Atap' => 'UD Bahan Bangunan Jaya',
            'Peralatan' => 'UD Bahan Bangunan Jaya',
        ];

        foreach ($supplierByCategory as $categoryName => $supplierName) {
            $categoryId = DB::table('categories')->where('name', $categoryName)->value('id');
            $supplierId = DB::table('suppliers')->where('name', $supplierName)->value('id');

            if (! $categoryId || ! $supplierId) {
                continue;
            }

            DB::table('products')
                ->where('category_id', $categoryId)
                ->whereNull('supplier_id')
                ->update(['supplier_id' => $supplierId]);
        }
    }
};
