<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\DamagedItemRequest;
use App\Models\DamagedItem;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DamagedItemController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $search = $this->scalarQuery($request, 'q');
        $typeValue = $this->scalarQuery($request, 'type') ?? $this->scalarQuery($request, 'jenis');
        $type = in_array($typeValue, [
            StockMovementType::Rusak->value,
            StockMovementType::Hilang->value,
        ], true) ? StockMovementType::from($typeValue) : null;

        $dateFrom = $this->dateQuery($request, 'date_from');
        $dateTo = $this->dateQuery($request, 'date_to');

        $query = DamagedItem::query()->with(['product.category', 'user']);

        if ($search) {
            $query->whereHas('product', function ($product) use ($search) {
                $product->where('name', 'like', '%'.$search.'%');
            });
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $typeCounts = (clone $query)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $counts = [
            'all' => (int) $typeCounts->sum(),
            'rusak' => (int) ($typeCounts->get(StockMovementType::Rusak->value) ?? 0),
            'hilang' => (int) ($typeCounts->get(StockMovementType::Hilang->value) ?? 0),
        ];

        if ($type) {
            $query->where('type', $type->value);
        }

        $stats = DamagedItem::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as rusak_quantity',
                [StockMovementType::Rusak->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as hilang_quantity',
                [StockMovementType::Hilang->value],
            )
            ->selectRaw('COUNT(*) as total_records')
            ->selectRaw('COUNT(DISTINCT product_id) as products_affected')
            ->first();

        return view('damaged-items.index', [
            'items' => $query->latest()->paginate(20)->withQueryString(),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'stock', 'unit']),
            'stats' => [
                'rusak' => (int) ($stats->rusak_quantity ?? 0),
                'hilang' => (int) ($stats->hilang_quantity ?? 0),
                'records' => (int) ($stats->total_records ?? 0),
                'products' => (int) ($stats->products_affected ?? 0),
            ],
            'counts' => $counts,
            'type' => $type?->value,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('damaged-items.index', ['catat' => 1]);
    }

    public function store(DamagedItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::findOrFail($data['product_id']);
        $quantity = (int) $data['quantity'];
        $type = StockMovementType::from($data['type']);

        if ($quantity > $product->stock) {
            return back()
                ->withErrors(['quantity' => "Jumlah melebihi stok saat ini ({$product->stock})."])
                ->withInput();
        }

        try {
            DB::transaction(function () use ($request, $product, $quantity, $type, $data) {
                $movement = $this->stockService->recordDamage(
                    $product,
                    $quantity,
                    $request->user(),
                    $type,
                    $data['notes'],
                );

                DamagedItem::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'stock_movement_id' => $movement->id,
                    'type' => $type,
                    'quantity' => $quantity,
                    'stock_before' => $movement->stock_before,
                    'stock_after' => $movement->stock_after,
                    'notes' => $data['notes'],
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()])->withInput();
        }

        $label = $type === StockMovementType::Rusak ? 'rusak' : 'hilang';

        return redirect()
            ->route('damaged-items.index')
            ->with('success', 'Tersimpan: '.number_format($quantity, 0, ',', '.')." {$product->name} dicatat {$label}. Stok sekarang ".number_format($product->fresh()->stock, 0, ',', '.').'.');
    }

    public function destroy(DamagedItem $damagedItem): RedirectResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403);

        $productName = $damagedItem->product?->name ?? 'Produk';

        DB::transaction(function () use ($damagedItem) {
            $product = Product::whereKey($damagedItem->product_id)->lockForUpdate()->firstOrFail();

            $product->stock += $damagedItem->quantity;

            if ($damagedItem->type === StockMovementType::Rusak) {
                $product->damaged_stock = max(0, (int) $product->damaged_stock - $damagedItem->quantity);
            }

            $product->save();

            $movement = $damagedItem->stockMovement;
            $damagedItem->delete();
            $movement?->delete();
        });

        return redirect()
            ->route('damaged-items.index')
            ->with('success', "Catatan {$productName} dibatalkan dan stok dikembalikan.");
    }
}
