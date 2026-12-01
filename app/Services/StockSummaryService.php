<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;

class StockSummaryService
{
    /**
     * Ringkasan stok bersama untuk Dashboard, Stok Barang, dan Laporan Stok.
     *
     * Barang tersedia  : total stok produk aktif saat ini.
     * Barang rusak     : total kuantitas mutasi bertipe rusak (hilang tidak dihitung).
     * Stok menipis     : produk aktif dengan minimum_stock > 0 dan stok <= minimum_stock.
     */
    public function getSummary(): array
    {
        $productStats = Product::query()
            ->active()
            ->selectRaw('COALESCE(SUM(stock), 0) as available, COUNT(*) as product_count')
            ->first();

        $available = (int) ($productStats->available ?? 0);
        $productCount = (int) ($productStats->product_count ?? 0);

        $damaged = (int) StockMovement::query()
            ->where('type', StockMovementType::Rusak->value)
            ->sum('quantity');

        $lowStockCount = Product::query()->lowStock()->count();

        $totalAll = $available + $damaged;
        $percentageDamaged = $totalAll > 0 ? round(($damaged / $totalAll) * 100, 1) : 0;

        return [
            'available' => $available,
            'damaged' => $damaged,
            'product_count' => $productCount,
            'low_stock_count' => $lowStockCount,
            'percentage_damaged' => $percentageDamaged,
            'total_all' => $totalAll,
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    public function getLowStockProducts(?int $limit = null)
    {
        $query = Product::with('category')
            ->lowStock()
            ->orderByRaw('stock ASC');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
