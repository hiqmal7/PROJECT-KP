<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockInRequest;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockInController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $search = $request->get('search', '');
        $supplierId = $request->get('supplier_id', '');
        $dateFrom = $this->dateQuery($request, 'date_from');
        $dateTo = $this->dateQuery($request, 'date_to');

        $query = StockIn::with(['supplier', 'user', 'details.product']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($supplierId && ctype_digit($supplierId)) {
            $query->where('supplier_id', (int) $supplierId);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $stockIns = $query->latest()->paginate(10)->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();

        return view('stock-ins.index', compact('stockIns', 'search', 'supplierId', 'dateFrom', 'dateTo', 'suppliers'));
    }

    public function create()
    {
        return view('stock-ins.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StockInRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $stockIn = DB::transaction(function () use ($data, $request) {
            $stockIn = StockIn::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $request->user()->id,
                'invoice_number' => $this->generateInvoiceNumber(),
            ]);

            $totalItems = 0;

            foreach ($data['items'] as $index => $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->where('supplier_id', $data['supplier_id'])
                    ->first();

                if (! $product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Produk yang dipilih tidak valid untuk supplier ini.',
                    ]);
                }

                $subtotal = (int) $item['quantity'] * (float) $item['price'];
                $totalItems += (int) $item['quantity'];

                $detail = $stockIn->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => round($subtotal, 2),
                ]);

                $this->stockService->increase($product, (int) $item['quantity'], $request->user(), $detail);
            }

            $stockIn->update(['total_items' => $totalItems]);

            return $stockIn;
        });

        return redirect()
            ->route('stock-ins.show', $stockIn)
            ->with('success', 'Barang masuk berhasil dicatat.');
    }

    public function show(StockIn $stockIn)
    {
        $stockIn->load(['supplier', 'user', 'details.product']);

        return view('stock-ins.show', compact('stockIn'));
    }

    private function generateInvoiceNumber(): string
    {
        $today = now()->toDateString();
        $dateForInvoice = now()->format('Ymd');
        $driver = DB::getDriverName();

        return DB::transaction(function () use ($today, $dateForInvoice, $driver) {
            if ($driver === 'mysql') {
                DB::statement("
                    INSERT INTO invoice_sequences (type, date, sequence, created_at, updated_at)
                    VALUES ('stock_in', ?, 1, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE
                        sequence = sequence + 1,
                        updated_at = NOW()
                ", [$today]);
            } else {
                $updated = DB::table('invoice_sequences')
                    ->where('type', 'stock_in')
                    ->where('date', $today)
                    ->increment('sequence');

                if (! $updated) {
                    DB::table('invoice_sequences')->insert([
                        'type' => 'stock_in',
                        'date' => $today,
                        'sequence' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $sequence = DB::table('invoice_sequences')
                ->where('type', 'stock_in')
                ->where('date', $today)
                ->first();

            $seq = $sequence->sequence;

            return 'SI-'.$dateForInvoice.'-'.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
        });
    }
}
