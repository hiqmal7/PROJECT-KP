<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function salesReport(Request $request): View
    {
        $this->authorizeOwner();

        $from = $this->dateQuery($request, 'date_start');
        $to = $this->dateQuery($request, 'date_end') ?? now();

        $query = Transaction::query();

        if ($from) {
            $query->whereDate('created_at', '>=', $from->toDateString());
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to->toDateString());
        }

        $dailySales = (clone $query)
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as total_transactions, SUM(total_price) as total_revenue')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get();

        $summary = [
            'transactions' => (clone $query)->count(),
            'revenue' => (float) (clone $query)->sum('total_price'),
        ];

        return view('reports.sales', compact('dailySales', 'summary', 'from', 'to'));
    }

    public function inventoryReport(): View
    {
        $this->authorizeOwner();

        $products = Product::with('category')
            ->withSum([
                'stockMovements as rusak_quantity' => fn ($movement) => $movement
                    ->where('type', StockMovementType::Rusak->value),
            ], 'quantity')
            ->orderBy('name')
            ->get();

        return view('reports.inventory', [
            'products' => $products,
            'criticalProducts' => $products->filter(fn (Product $product) => $product->is_active && $product->isLowStock()),
        ]);
    }

    public function stockMovementReport(Request $request): View
    {
        $this->authorizeOwner();

        $from = $this->dateQuery($request, 'date_start');
        $to = $this->dateQuery($request, 'date_end') ?? now();

        $query = StockMovement::with(['product', 'user']);

        $typeValue = $this->scalarQuery($request, 'type');
        $type = $typeValue ? StockMovementType::tryFrom($typeValue) : null;

        if ($type) {
            $query->where('type', $type->value);
        }

        $productId = $this->scalarQuery($request, 'product_id');
        if ($productId !== null && ctype_digit($productId)) {
            $query->where('product_id', (int) $productId);
        }

        if ($from) {
            $query->whereDate('created_at', '>=', $from->toDateString());
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to->toDateString());
        }

        $movements = $query->latest()->get();

        return view('reports.stock-movements', [
            'movements' => $movements,
            'products' => Product::active()->orderBy('name')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function deliveryReport(Request $request): View
    {
        $this->authorizeOwner();

        $query = Delivery::with(['transaction.user']);

        $status = $this->scalarQuery($request, 'status');
        if ($status !== null) {
            $query->where('status', $status);
        }

        $deliveries = $query->latest()->get();

        return view('reports.deliveries', compact('deliveries'));
    }

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403);
    }
}
