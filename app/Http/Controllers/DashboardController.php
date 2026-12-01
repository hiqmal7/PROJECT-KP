<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StockSummaryService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly StockSummaryService $stockSummaryService) {}

    public function index(): View
    {
        $user = auth()->user();

        $data = ['user' => $user];

        if ($user->isOwner()) {
            $data += $this->ownerStats();
        } elseif ($user->isKasir()) {
            $data += $this->kasirStats($user);
        } else {
            $data += $this->pramuniagaStats();
        }

        return view('dashboard.index', $data);
    }

    private function ownerStats(): array
    {
        $today = Transaction::whereDate('created_at', today())
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_price), 0) as revenue')
            ->first();

        $pendapatanMingguIni = (float) Transaction::where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->sum('total_price');

        $pendapatanBulanIni = (float) Transaction::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_price');

        $stockSummary = $this->stockSummaryService->getSummary();
        $lowStockProducts = $this->stockSummaryService->getLowStockProducts(5);

        return [
            'totalProducts' => Product::active()->count(),
            'todayTransactions' => (int) $today->count,
            'todayRevenue' => (float) $today->revenue,
            'pendapatanHariIni' => (float) $today->revenue,
            'pendapatanMingguIni' => $pendapatanMingguIni,
            'pendapatanBulanIni' => $pendapatanBulanIni,
            'totalPendapatan' => (float) Transaction::sum('total_price'),
            'lowStockProducts' => $lowStockProducts,
            'recentTransactions' => Transaction::with('user')->latest()->limit(5)->get(),
            'recentMovements' => StockMovement::with(['product', 'user'])->latest()->limit(5)->get(),
            'stockSummary' => $stockSummary,
        ];
    }

    private function kasirStats(User $user): array
    {
        $today = $user->transactions()
            ->whereDate('created_at', today())
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_price), 0) as revenue')
            ->first();

        return [
            'todayTransactions' => (int) $today->count,
            'todayRevenue' => (float) $today->revenue,
            'recentTransactions' => $user->transactions()->with('user')->latest()->limit(5)->get(),
        ];
    }

    private function pramuniagaStats(): array
    {
        return [
            'lowStockProducts' => $this->stockSummaryService->getLowStockProducts(5),
            'recentMovements' => StockMovement::with(['product', 'user'])->latest()->limit(5)->get(),
        ];
    }
}
