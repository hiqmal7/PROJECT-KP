<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah keterangan mutasi dan reklasifikasi data barang rusak lama.
     *
     * Mutasi lama dari fitur "Catat Barang Rusak/Hilang" tersimpan sebagai
     * tipe out dengan reference_type StockDamage. Agar tetap terhitung pada
     * ringkasan Barang Rusak, baris tersebut diubah menjadi tipe rusak
     * tanpa mengubah jumlah maupun stok.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('note', 255)->nullable()->after('reference_id');
        });

        DB::table('stock_movements')
            ->where('type', 'out')
            ->where('reference_type', 'App\\Models\\StockDamage')
            ->update([
                'type' => 'rusak',
                'note' => 'Data lama',
            ]);
    }

    public function down(): void
    {
        DB::table('stock_movements')
            ->where('type', 'rusak')
            ->where('note', 'Data lama')
            ->update([
                'type' => 'out',
                'note' => null,
            ]);

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
