<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    /**
     * Tambah stok produk dan catat stock_movement tipe in.
     *
     * WAJIB dipanggil di dalam DB::transaction() agar row tetap terkunci
     * sampai transaksi selesai.
     */
    public function increase(Product $product, int $quantity, User $user, Model $reference): StockMovement
    {
        // Kunci baris produk agar stok tidak berubah oleh transaksi lain
        // selama proses berjalan.
        $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

        $before = $locked->stock;
        $after = $before + $quantity;

        $locked->update(['stock' => $after]);

        return $this->record($locked, $user, $reference, StockMovementType::In, $quantity, $before, $after);
    }

    /**
     * Kurangi stok produk dan catat stock_movement tipe out.
     *
     * Melempar exception bila stok tidak mencukupi agar transaksi di-rollback.
     */
    public function decrease(Product $product, int $quantity, User $user, Model $reference): StockMovement
    {
        // Kunci baris produk agar stok tidak berubah oleh transaksi lain
        // selama proses checkout.
        $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

        $before = $locked->stock;

        if ($before < $quantity) {
            throw new RuntimeException("Stok {$locked->name} tidak mencukupi (sisa {$before}).");
        }

        $after = $before - $quantity;

        $locked->update(['stock' => $after]);

        return $this->record($locked, $user, $reference, StockMovementType::Out, $quantity, $before, $after);
    }

    /**
     * Catat barang rusak/hilang: kurangi stok tersedia dan simpan alasannya.
     * Hanya tipe rusak yang menambah kolom damaged_stock; barang hilang tidak
     * dihitung sebagai barang rusak.
     */
    public function recordDamage(Product $product, int $quantity, User $user, StockMovementType $type, string $note): StockMovement
    {
        if (! $type->isDamageOrLoss()) {
            throw new \InvalidArgumentException('Tipe mutasi harus rusak atau hilang.');
        }

        return DB::transaction(function () use ($product, $quantity, $user, $type, $note) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $before = $locked->stock;

            if ($before < $quantity) {
                throw new RuntimeException("Stok {$locked->name} tidak mencukupi (sisa {$before}).");
            }

            $after = $before - $quantity;
            $locked->stock = $after;

            if ($type === StockMovementType::Rusak) {
                $locked->damaged_stock = ($locked->damaged_stock ?? 0) + $quantity;
            }

            $locked->save();

            return $locked->stockMovements()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
            ]);
        });
    }

    private function record(
        Product $product,
        User $user,
        Model $reference,
        StockMovementType $type,
        int $quantity,
        int $before,
        int $after
    ): StockMovement {
        return $product->stockMovements()->create([
            'user_id' => $user->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => method_exists($reference, 'getMorphClass') ? $reference->getMorphClass() : get_class($reference),
            'reference_id' => method_exists($reference, 'getKey') && is_numeric($reference->getKey()) ? $reference->getKey() : null,
        ]);
    }
}
