<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockInRequest;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockInController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index()
    {
        $stockIns = StockIn::with(['supplier', 'user', 'details.product'])
            ->latest()
            ->paginate(20);

        return view('stock-ins.index', compact('stockIns'));
    }

    public function create()
    {
        return view('stock-ins.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StockInRequest $request)
    {
        $data = $request->validated();

        // Seluruh perubahan stok dibuat atomik: header, detail, penambahan
        // stok, dan stock movement. Jika satu gagal, semuanya dirollback.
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

                // Tambah stok + catat stock movement tipe in.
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
        $count = StockIn::whereDate('created_at', today())->count() + 1;

        return 'SI-'.now()->format('Ymd').'-'.str_pad((string) $count, 6, '0', STR_PAD_LEFT);
    }
}
