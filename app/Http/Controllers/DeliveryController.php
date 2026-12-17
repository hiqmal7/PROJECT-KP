<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Http\Requests\DeliveryStatusRequest;
use App\Models\Delivery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $this->scalarQuery($request, 'search');
        $status = $this->scalarQuery($request, 'status');
        $dateFrom = $this->dateQuery($request, 'date_from');
        $dateTo = $this->dateQuery($request, 'date_to');

        $query = Delivery::with(['transaction.user', 'transaction.details.product']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('transaction', fn ($t) => $t
                    ->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")))
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        if ($status && in_array($status, ['pending', 'diproses', 'dikirim', 'selesai'])) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $deliveries = $query->latest()->paginate(10)->withQueryString();

        $statusLabels = [
            'pending' => 'Menunggu',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
        ];

        return view('deliveries.index', compact('deliveries', 'search', 'status', 'dateFrom', 'dateTo', 'statusLabels'));
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['transaction.user', 'transaction.details.product']);

        return view('deliveries.show', compact('delivery'));
    }

    public function updateStatus(DeliveryStatusRequest $request, Delivery $delivery): RedirectResponse
    {
        abort_unless(auth()->user()->isPramuniaga(), 403);

        $nextStatus = DeliveryStatus::from($request->validated('status'));

        if (! $delivery->status->canTransitionTo($nextStatus)) {
            return redirect()
                ->back()
                ->with('error', "Status tidak dapat diubah dari {$delivery->status->value} ke {$nextStatus->value}.");
        }

        $driverName = $delivery->driver_name;

        if (! $driverName && $delivery->status === DeliveryStatus::Pending && $request->filled('driver_name')) {
            $driverName = trim((string) $request->validated('driver_name'));
        }

        $delivery->update([
            'status' => $nextStatus,
            'driver_name' => $driverName,
        ]);

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('success', "Status pengiriman diperbarui menjadi {$nextStatus->value}.");
    }
}
