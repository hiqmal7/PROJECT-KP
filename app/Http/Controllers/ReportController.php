<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Services\XlsxWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const DELIVERY_STATUS_LABELS = [
        'pending' => 'Menunggu',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
    ];

    public function salesReport(Request $request): View
    {
        $this->authorizeOwner();

        ['query' => $query, 'from' => $from, 'to' => $to, 'search' => $search, 'paymentMethod' => $paymentMethod] = $this->salesQuery($request);

        $dailySalesQuery = (clone $query)
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as total_transactions, SUM(total_price) as total_revenue')
            ->groupBy('sale_date')
            ->orderBy('sale_date');

        $dailySales = $dailySalesQuery->paginate(10, ['*'], 'daily_page')->withQueryString();

        $summary = [
            'transactions' => (clone $query)->count(),
            'revenue' => (float) (clone $query)->sum('total_price'),
        ];

        $transactions = $query->latest()->paginate(10)->withQueryString();

        return view('reports.sales', compact('dailySales', 'summary', 'transactions', 'from', 'to', 'search', 'paymentMethod'));
    }

    public function salesExport(Request $request): StreamedResponse
    {
        $this->authorizeOwner();

        ['query' => $query, 'from' => $from, 'to' => $to] = $this->salesQuery($request);

        $dailyRows = [];
        $dailySales = (clone $query)
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as total_transactions, SUM(total_price) as total_revenue')
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get();

        foreach ($dailySales as $index => $row) {
            $dailyRows[] = [
                $index + 1,
                (string) $row->sale_date,
                (int) $row->total_transactions,
                (float) $row->total_revenue,
            ];
        }

        $transactionRows = [];

        foreach ($query->latest()->get() as $index => $transaction) {
            $transactionRows[] = [
                $index + 1,
                $transaction->invoice_number,
                $transaction->created_at->format('d/m/Y H:i'),
                $transaction->user->name,
                (float) $transaction->total_price,
                $transaction->paymentMethodLabel(),
                $transaction->delivery_type->value === 'dikirim' ? 'Dikirim' : 'Diambil',
                $transaction->isBon() ? 'Belum Lunas' : 'Lunas',
            ];
        }

        return XlsxWriter::download('laporan-penjualan.xlsx', [
            [
                'name' => 'Penjualan per Hari',
                'title' => 'Laporan Penjualan',
                'subtitle' => $this->exportSubtitle($from, $to),
                'headers' => ['No', 'Tanggal', 'Jumlah Transaksi', 'Pendapatan'],
                'rows' => $dailyRows,
                'widths' => [6, 14, 18, 18],
            ],
            [
                'name' => 'Daftar Transaksi',
                'title' => 'Laporan Penjualan — Daftar Transaksi',
                'subtitle' => $this->exportSubtitle($from, $to),
                'headers' => ['No', 'No. Invoice', 'Tanggal', 'Kasir', 'Total', 'Metode Bayar', 'Jenis', 'Status Bayar'],
                'rows' => $transactionRows,
                'widths' => [6, 22, 18, 18, 16, 14, 12, 14],
            ],
        ]);
    }

    public function inventoryReport(Request $request): View
    {
        $this->authorizeOwner();

        ['query' => $query, 'search' => $search, 'categoryId' => $categoryId, 'stockStatus' => $stockStatus] = $this->inventoryQuery($request);

        $products = $query->orderBy('name')->paginate(10)->withQueryString();

        $categories = Category::orderBy('name')->get();

        $summaryQuery = Product::withSum([
            'stockMovements as rusak_quantity' => fn ($movement) => $movement
                ->where('type', StockMovementType::Rusak->value),
        ], 'quantity');

        $totalProducts = (clone $summaryQuery)->count();
        $totalStock = (int) (clone $summaryQuery)->sum('stock');
        $criticalCount = (clone $summaryQuery)->whereRaw('stock > 0 AND stock <= minimum_stock AND minimum_stock > 0')->count();
        $emptyCount = (clone $summaryQuery)->where('stock', 0)->count();

        $summary = [
            'total_products' => $totalProducts,
            'total_stock' => $totalStock,
            'critical_count' => $criticalCount,
            'empty_count' => $emptyCount,
        ];

        // For backward compatibility with existing tests
        $criticalProducts = Product::with('category')
            ->withSum([
                'stockMovements as rusak_quantity' => fn ($movement) => $movement
                    ->where('type', StockMovementType::Rusak->value),
            ], 'quantity')
            ->where('is_active', true)
            ->whereRaw('stock > 0 AND stock <= minimum_stock AND minimum_stock > 0')
            ->get();

        return view('reports.inventory', compact('products', 'categories', 'summary', 'criticalProducts', 'search', 'categoryId', 'stockStatus'));
    }

    public function inventoryExport(Request $request): StreamedResponse
    {
        $this->authorizeOwner();

        ['query' => $query] = $this->inventoryQuery($request);

        $rows = [];

        foreach ($query->orderBy('name')->get() as $index => $product) {
            $rows[] = [
                $index + 1,
                $product->name,
                $product->category?->name ?? '-',
                (int) $product->stock,
                (int) ($product->rusak_quantity ?? 0),
                (int) $product->minimum_stock,
                $product->unit,
                (float) $product->price,
                $this->stockStatusLabel($product),
            ];
        }

        return XlsxWriter::download('laporan-stok.xlsx', [
            [
                'name' => 'Daftar Produk',
                'title' => 'Laporan Stok',
                'subtitle' => $this->exportSubtitle(null, now()),
                'headers' => ['No', 'Produk', 'Kategori', 'Stok Tersedia', 'Stok Rusak', 'Minimum', 'Satuan', 'Harga', 'Status'],
                'rows' => $rows,
                'widths' => [6, 28, 18, 14, 12, 11, 10, 14, 12],
            ],
        ]);
    }

    public function stockMovementReport(Request $request): View
    {
        $this->authorizeOwner();

        ['query' => $query, 'from' => $from, 'to' => $to, 'search' => $search, 'type' => $type, 'productId' => $productId] = $this->stockMovementQuery($request);

        $movements = $query->latest()->paginate(10)->withQueryString();

        $products = Product::active()->orderBy('name')->get();

        $summaryQuery = (clone $query);
        $totalIn = (int) (clone $summaryQuery)->where('type', StockMovementType::In->value)->sum('quantity');
        $totalOut = (int) (clone $summaryQuery)->where('type', StockMovementType::Out->value)->sum('quantity');
        $totalRusak = (int) (clone $summaryQuery)->where('type', StockMovementType::Rusak->value)->sum('quantity');
        $totalHilang = (int) (clone $summaryQuery)->where('type', StockMovementType::Hilang->value)->sum('quantity');
        $totalActivities = (int) (clone $summaryQuery)->count();

        $summary = [
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'total_rusak' => $totalRusak,
            'total_hilang' => $totalHilang,
            'total_activities' => $totalActivities,
        ];

        return view('reports.stock-movements', compact('movements', 'products', 'summary', 'from', 'to', 'search', 'type', 'productId'));
    }

    public function stockMovementExport(Request $request): StreamedResponse
    {
        $this->authorizeOwner();

        ['query' => $query, 'from' => $from, 'to' => $to] = $this->stockMovementQuery($request);

        $rows = [];

        foreach ($query->latest()->get() as $index => $movement) {
            $rows[] = [
                $index + 1,
                $movement->product->name,
                $movement->user->name,
                $movement->type->label(),
                (int) $movement->quantity,
                (int) $movement->stock_before,
                (int) $movement->stock_after,
                $movement->created_at->format('d/m/Y H:i'),
            ];
        }

        return XlsxWriter::download('laporan-mutasi-stok.xlsx', [
            [
                'name' => 'Riwayat Mutasi',
                'title' => 'Laporan Mutasi Stok',
                'subtitle' => $this->exportSubtitle($from, $to),
                'headers' => ['No', 'Produk', 'Petugas', 'Tipe', 'Qty', 'Stok Sebelum', 'Stok Sesudah', 'Waktu'],
                'rows' => $rows,
                'widths' => [6, 28, 20, 12, 9, 14, 14, 18],
            ],
        ]);
    }

    public function deliveryReport(Request $request): View
    {
        $this->authorizeOwner();

        ['query' => $query, 'status' => $status] = $this->deliveryQuery($request);

        $deliveries = $query->latest()->paginate(10)->withQueryString();

        return view('reports.deliveries', compact('deliveries', 'status'));
    }

    public function deliveryExport(Request $request): StreamedResponse
    {
        $this->authorizeOwner();

        ['query' => $query] = $this->deliveryQuery($request);

        $rows = [];

        foreach ($query->latest()->get() as $index => $delivery) {
            $rows[] = [
                $index + 1,
                $delivery->transaction->invoice_number,
                $delivery->recipient_name,
                $delivery->delivery_address,
                $delivery->driver_name ?? '-',
                self::DELIVERY_STATUS_LABELS[$delivery->status->value] ?? $delivery->status->value,
                $delivery->transaction->user->name,
            ];
        }

        return XlsxWriter::download('laporan-pengiriman.xlsx', [
            [
                'name' => 'Daftar Pengiriman',
                'title' => 'Laporan Pengiriman',
                'subtitle' => $this->exportSubtitle(null, now()),
                'headers' => ['No', 'No. Invoice', 'Penerima', 'Alamat', 'Driver', 'Status', 'Kasir'],
                'rows' => $rows,
                'widths' => [6, 22, 20, 34, 16, 14, 20],
            ],
        ]);
    }

    /**
     * @return array{query: Builder, from: Carbon|null, to: Carbon, search: string|null, paymentMethod: string|null}
     */
    private function salesQuery(Request $request): array
    {
        $from = $this->dateQuery($request, 'date_start');
        $to = $this->dateQuery($request, 'date_end') ?? now();
        $search = $this->scalarQuery($request, 'search');
        $paymentMethod = $this->scalarQuery($request, 'payment_method');

        $query = Transaction::with(['user', 'delivery']);

        if ($from) {
            $query->whereDate('created_at', '>=', $from->toDateString());
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to->toDateString());
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($paymentMethod && in_array($paymentMethod, ['cash', 'transfer', 'bon'])) {
            $query->where('payment_method', $paymentMethod);
        }

        return compact('query', 'from', 'to', 'search', 'paymentMethod');
    }

    /**
     * @return array{query: Builder, search: string|null, categoryId: string|null, stockStatus: string|null}
     */
    private function inventoryQuery(Request $request): array
    {
        $search = $this->scalarQuery($request, 'search');
        $categoryId = $this->scalarQuery($request, 'category_id');
        $stockStatus = $this->scalarQuery($request, 'stock_status');

        $query = Product::with(['category', 'supplier'])
            ->withSum([
                'stockMovements as rusak_quantity' => fn ($movement) => $movement
                    ->where('type', StockMovementType::Rusak->value),
            ], 'quantity');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($categoryId && ctype_digit($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($stockStatus && $stockStatus !== 'all') {
            $query->where(function ($q) use ($stockStatus) {
                match ($stockStatus) {
                    'habis' => $q->where('stock', 0),
                    'menipis' => $q->whereRaw('stock > 0 AND stock <= minimum_stock AND minimum_stock > 0'),
                    'aman' => $q->whereRaw('(stock > minimum_stock OR minimum_stock = 0) AND stock > 0'),
                    'nonaktif' => $q->where('is_active', false),
                    default => null,
                };
            });
        }

        return compact('query', 'search', 'categoryId', 'stockStatus');
    }

    /**
     * @return array{query: Builder, from: Carbon|null, to: Carbon, search: string|null, type: StockMovementType|null, productId: string|null}
     */
    private function stockMovementQuery(Request $request): array
    {
        $from = $this->dateQuery($request, 'date_start');
        $to = $this->dateQuery($request, 'date_end') ?? now();
        $search = $this->scalarQuery($request, 'search');
        $typeValue = $this->scalarQuery($request, 'type');
        $productId = $this->scalarQuery($request, 'product_id');

        $type = $typeValue ? StockMovementType::tryFrom($typeValue) : null;

        $query = StockMovement::with(['product', 'user']);

        if ($type) {
            $query->where('type', $type->value);
        }

        if ($productId && ctype_digit($productId)) {
            $query->where('product_id', (int) $productId);
        }

        if ($search) {
            $query->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        if ($from) {
            $query->whereDate('created_at', '>=', $from->toDateString());
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to->toDateString());
        }

        return compact('query', 'from', 'to', 'search', 'type', 'productId');
    }

    /**
     * @return array{query: Builder, status: string|null}
     */
    private function deliveryQuery(Request $request): array
    {
        $status = $this->scalarQuery($request, 'status');

        $query = Delivery::with(['transaction.user']);

        if ($status !== null) {
            $query->where('status', $status);
        }

        return compact('query', 'status');
    }

    private function exportSubtitle(?Carbon $from, ?Carbon $to): string
    {
        $period = 'Periode: '.($from?->format('d/m/Y') ?? 'Semua tanggal').' s/d '.($to?->format('d/m/Y') ?? 'sekarang');

        return $period.' · Dicetak oleh '.auth()->user()?->name.' pada '.now()->format('d/m/Y H:i');
    }

    private function stockStatusLabel(Product $product): string
    {
        if ($product->stock === 0) {
            return 'Habis';
        }

        if ($product->isLowStock()) {
            return 'Menipis';
        }

        return $product->is_active ? 'Aman' : 'Nonaktif';
    }

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403);
    }
}
