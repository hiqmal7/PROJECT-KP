<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Http\Requests\DeliveryStatusRequest;
use App\Models\Delivery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DeliveryController extends Controller
{
    public function index(): View
    {
        $deliveries = Delivery::with(['transaction.user', 'transaction.details.product'])
            ->latest()
            ->paginate(20);

        return view('deliveries.index', compact('deliveries'));
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['transaction.user', 'transaction.details.product']);

        return view('deliveries.show', compact('delivery'));
    }

    public function updateStatus(DeliveryStatusRequest $request, Delivery $delivery): RedirectResponse
    {
        // Guard ganda: route middleware role:pramuniaga (Step 9) + cek di controller
        // agar akses tetap aman walau route middleware terlewat.
        abort_unless(auth()->user()->isPramuniaga(), 403);

        $nextStatus = DeliveryStatus::from($request->validated('status'));

        if (! $delivery->status->canTransitionTo($nextStatus)) {
            return redirect()
                ->back()
                ->with('error', "Status tidak dapat diubah dari {$delivery->status->value} ke {$nextStatus->value}.");
        }

        // Satu pembaruan database saja; tidak perlu DB::transaction.
        // driver_name: pertahankan yang sudah ada; hanya boleh diisi saat masih pending.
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
