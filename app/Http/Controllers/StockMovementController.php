<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockMovement::query()
            ->with(['product', 'user'])
            ->whereIn('type', [StockMovementType::In->value, StockMovementType::Out->value]);

        $search = $this->scalarQuery($request, 'q');
        if ($search) {
            $query->whereHas('product', function ($product) use ($search) {
                $product->where('name', 'like', '%'.$search.'%');
            });
        }

        $productId = $this->scalarQuery($request, 'product_id');
        if ($productId !== null && ctype_digit($productId)) {
            $query->where('product_id', (int) $productId);
        }

        $dateFrom = $this->dateQuery($request, 'date_from');
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = $this->dateQuery($request, 'date_to');
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        // Jumlah tiap jenis mengikuti filter pencarian/tanggal, bukan filter jenis.
        $typeCounts = (clone $query)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $counts = [
            'all' => (int) $typeCounts->sum(),
            'in' => (int) ($typeCounts->get(StockMovementType::In->value) ?? 0),
            'out' => (int) ($typeCounts->get(StockMovementType::Out->value) ?? 0),
        ];

        $jenisParam = $this->scalarQuery($request, 'jenis') ?? $this->scalarQuery($request, 'type');
        $jenis = in_array($jenisParam, [
            StockMovementType::In->value,
            StockMovementType::Out->value,
        ], true) ? StockMovementType::from($jenisParam) : null;

        if ($jenis) {
            $query->where('type', $jenis->value);
        }

        return view('stock-movements.index', [
            'movements' => $query->latest()->paginate(30)->withQueryString(),
            'counts' => $counts,
            'jenis' => $jenis?->value,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }
}
