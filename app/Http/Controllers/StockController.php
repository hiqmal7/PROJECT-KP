<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Services\StockSummaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private readonly StockSummaryService $stockSummaryService) {}

    public function index(Request $request): View
    {
        $summary = $this->stockSummaryService->getSummary();

        $query = Product::with('category')
            ->active()
            ->withSum([
                'stockMovements as rusak_quantity' => fn ($movement) => $movement
                    ->where('type', StockMovementType::Rusak->value),
            ], 'quantity')
            ->orderByRaw('stock ASC');

        $filter = $request->input('filter');

        if ($filter === 'menipis') {
            $query->lowStock();
        } elseif ($filter === 'rusak') {
            $query->whereHas('stockMovements', function ($movement) {
                $movement->where('type', StockMovementType::Rusak->value);
            });
        }

        $products = $query->paginate(15)->withQueryString();

        $damagedCount = Product::query()
            ->active()
            ->whereHas('stockMovements', function ($movement) {
                $movement->where('type', StockMovementType::Rusak->value);
            })
            ->count();

        return view('stocks.index', [
            'summary' => $summary,
            'products' => $products,
            'filter' => $filter,
            'allCount' => $summary['product_count'],
            'lowStockCount' => $summary['low_stock_count'],
            'damagedCount' => $damagedCount,
        ]);
    }
}
