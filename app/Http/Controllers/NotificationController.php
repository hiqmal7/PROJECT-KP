<?php

namespace App\Http\Controllers;

use App\Models\DamagedItem;
use App\Models\Delivery;
use App\Models\NotificationDismissal;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\Transaction;
use App\Services\StockSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class NotificationController extends Controller
{
    public function __construct(private readonly StockSummaryService $stockSummaryService) {}

    /**
     * Data notifikasi untuk tombol lonceng top-bar (khusus Owner).
     *
     * @return array{total: int, low_stock: array<int, array<string, mixed>>, damaged_recent: array<int, array<string, mixed>>, activity: array<int, array<string, mixed>>}
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $dismissed = NotificationDismissal::where('user_id', $request->user()->id)->pluck('key');

        $lowStock = $this->lowStockNotifications()
            ->reject(fn (array $notification) => $dismissed->contains($notification['key']))
            ->values();
        $damagedRecent = $this->damagedNotifications()
            ->reject(fn (array $notification) => $dismissed->contains($notification['key']))
            ->values();
        $activity = $this->activityNotifications()
            ->reject(fn (array $notification) => $dismissed->contains($notification['key']))
            ->values();

        return response()->json([
            'total' => $lowStock->count() + $damagedRecent->count() + $activity->count(),
            'low_stock' => $lowStock->all(),
            'damaged_recent' => $damagedRecent->all(),
            'activity' => $activity->all(),
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dihapus oleh Owner (persisten per user).
     */
    public function dismiss(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:/^(low:\d+|dmg:\d+|act:[a-z_]+:\d+)$/'],
        ]);

        NotificationDismissal::firstOrCreate([
            'user_id' => $request->user()->id,
            'key' => $validated['key'],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Produk yang stoknya menyentuh/di bawah batas minimum (logika lowStock sistem).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function lowStockNotifications(): Collection
    {
        return $this->stockSummaryService
            ->getLowStockProducts(10)
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'key' => 'low:'.$product->id,
                'title' => $product->name,
                'description' => "Stok {$product->stock} · minimum {$product->minimum_stock}",
                'time' => null,
            ])
            ->values();
    }

    /**
     * Catatan barang rusak/hilang terbaru.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function damagedNotifications(): Collection
    {
        return DamagedItem::with('product')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (DamagedItem $item): array => [
                'id' => $item->id,
                'key' => 'dmg:'.$item->id,
                'title' => ($item->product->name ?? 'Produk terhapus').' — '.$item->type->label(),
                'description' => 'Jumlah '.$item->quantity.($item->notes ? ' · '.$item->notes : ''),
                'time' => $item->created_at?->format('d/m/Y H:i'),
            ])
            ->values();
    }

    /**
     * Ringkasan aktivitas operasional terbaru: transaksi, pengiriman, barang masuk.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function activityNotifications(): Collection
    {
        $items = collect();

        $items = $items->merge(
            Transaction::with('user')
                ->latest()
                ->limit(4)
                ->get()
                ->map(fn (Transaction $transaction): array => [
                    'type' => 'transaction',
                    'id' => $transaction->id,
                    'key' => 'act:transaction:'.$transaction->id,
                    'title' => 'Transaksi '.$transaction->invoice_number,
                    'description' => 'Rp '.number_format((float) $transaction->total_price, 0, ',', '.')
                        .($transaction->user ? ' · '.$transaction->user->name : ''),
                    'time' => $transaction->created_at?->format('d/m/Y H:i'),
                    'sort' => $transaction->created_at?->getTimestamp() ?? 0,
                ])
        );

        $items = $items->merge(
            Delivery::with('transaction')
                ->latest()
                ->limit(3)
                ->get()
                ->map(fn (Delivery $delivery): array => [
                    'type' => 'delivery',
                    'id' => $delivery->id,
                    'key' => 'act:delivery:'.$delivery->id,
                    'title' => 'Pengiriman ke '.$delivery->recipient_name,
                    'description' => 'Status: '.ucfirst($delivery->status->value)
                        .($delivery->transaction ? ' · '.$delivery->transaction->invoice_number : ''),
                    'time' => $delivery->created_at?->format('d/m/Y H:i'),
                    'sort' => $delivery->created_at?->getTimestamp() ?? 0,
                ])
        );

        $items = $items->merge(
            StockIn::with('supplier')
                ->latest()
                ->limit(3)
                ->get()
                ->map(fn (StockIn $stockIn): array => [
                    'type' => 'stock_in',
                    'id' => $stockIn->id,
                    'key' => 'act:stock_in:'.$stockIn->id,
                    'title' => 'Barang masuk '.$stockIn->invoice_number,
                    'description' => ($stockIn->supplier->name ?? 'Tanpa supplier')
                        .' · '.$stockIn->total_items.' item',
                    'time' => $stockIn->created_at?->format('d/m/Y H:i'),
                    'sort' => $stockIn->created_at?->getTimestamp() ?? 0,
                ])
        );

        return $items
            ->sortByDesc('sort')
            ->take(6)
            ->values();
    }
}
