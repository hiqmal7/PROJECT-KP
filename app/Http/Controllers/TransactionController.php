<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Http\Requests\TransactionRequest;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransactionController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(): View
    {
        $transactions = Transaction::with(['details.product', 'delivery'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('transactions.index', compact('transactions'));
    }

    public function create(): View
    {
        $products = Product::active()
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('transactions.create', compact('products'));
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        try {
            $transaction = DB::transaction(fn () => $this->performCheckout($request->validated(), $request->user()));
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $params = ['transaction' => $transaction];

        if ($transaction->isDiambil()) {
            $params['print'] = 1;
        }

        return redirect()
            ->route('transactions.show', $params)
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    public function show(Transaction $transaction): View
    {
        abort_unless($transaction->user_id === auth()->id() || auth()->user()->isOwner(), 403);

        $transaction->load(['user', 'details.product', 'delivery', 'paidBy']);

        return view('transactions.show', compact('transaction'));
    }

    public function markPickedUp(Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === auth()->id(), 403);

        if (! $transaction->isDiambil()) {
            return redirect()->back()->with('error', 'Hanya transaksi "diambil di toko" yang bisa ditandai sudah diambil.');
        }

        if ($transaction->picked_up_at !== null) {
            return redirect()->back()->with('success', 'Transaksi ini sudah ditandai diambil sebelumnya.');
        }

        $transaction->picked_up_at = now();
        $transaction->save();

        return redirect()->back()->with('success', 'Barang ditandai sudah diambil oleh pelanggan.');
    }

    public function markPaid(Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === auth()->id() || auth()->user()->isOwner(), 403);

        if (! $transaction->isBon()) {
            return redirect()->back()->with('error', 'Hanya transaksi bon/kredit yang bisa ditandai lunas.');
        }

        if ($transaction->isPaid()) {
            return redirect()->back()->with('success', 'Bon ini sudah ditandai lunas.');
        }

        $transaction->paid_at = now();
        $transaction->paid_by = auth()->id();
        $transaction->save();

        return redirect()->back()->with('success', 'Bon berhasil ditandai lunas.');
    }

    /**
     * Inti checkout POS.
     *
     * Harga dan total dihitung ulang dari database (tidak pernah percaya
     * nilai yang dikirim client). Pengurangan stok dilakukan oleh StockService
     * dengan lockForUpdate(); jika stok tidak cukup pada salah satu item,
     * exception dilempar dan DB::transaction membatalkan seluruh proses.
     */
    private function performCheckout(array $data, User $user): Transaction
    {
        $items = collect($data['items']);

        // Lock produk yang akan dibeli untuk mencegah race condition (TOCTOU).
        // Kunci baris produk sebelum cek stok dan sebelum create transaction.
        $productIds = $items->pluck('product_id')->unique()->values()->all();
        $products = Product::whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $totalPrice = 0;
        $cart = [];

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);

            if (! $product || ! $product->is_active) {
                throw new RuntimeException('Produk tidak valid.');
            }

            if ($product->stock < (int) $item['quantity']) {
                throw new RuntimeException("Stok {$product->name} tidak mencukupi (sisa {$product->stock}).");
            }

            $subtotal = (int) $item['quantity'] * (float) $product->price;
            $totalPrice += $subtotal;

            $cart[] = [
                'product' => $product,
                'quantity' => (int) $item['quantity'],
                'price' => $product->price,
                'subtotal' => round($subtotal, 2),
            ];
        }

        if ($data['payment_method'] === 'cash'
            && isset($data['paid_amount'])
            && (float) $data['paid_amount'] < $totalPrice) {
            throw new RuntimeException('Uang dibayar kurang dari total pembayaran.');
        }

        $isPaid = $data['payment_method'] !== 'bon';

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'total_price' => round($totalPrice, 2),
            'payment_method' => $data['payment_method'],
            'paid_at' => $isPaid ? now() : null,
            'paid_by' => $isPaid ? $user->id : null,
            'delivery_type' => $data['delivery_type'],
            'notes' => isset($data['notes']) && $data['notes'] !== '' ? trim($data['notes']) : null,
        ]);

        foreach ($cart as $detail) {
            $transactionDetail = $transaction->details()->create([
                'product_id' => $detail['product']->id,
                'quantity' => $detail['quantity'],
                'price' => $detail['price'],
                'subtotal' => $detail['subtotal'],
            ]);

            // Lock baris produk, cek stok sekali lagi, kurangi stok,
            // lalu catat stock movement tipe out (atomic dengan detail).
            $this->stockService->decrease($detail['product'], $detail['quantity'], $user, $transactionDetail);
        }

        if ($data['delivery_type'] === DeliveryType::Dikirim->value) {
            $transaction->delivery()->create([
                'recipient_name' => $data['recipient_name'],
                'delivery_address' => $data['delivery_address'],
                'status' => DeliveryStatus::Pending,
            ]);
        }

        if ($data['delivery_type'] === DeliveryType::Diambil->value && ! empty($data['picked_up'])) {
            $transaction->picked_up_at = now();
            $transaction->save();
        }

        return $transaction;
    }

    private function generateInvoiceNumber(): string
    {
        $today = now()->toDateString(); // Y-m-d for database
        $dateForInvoice = now()->format('Ymd'); // Ymd for invoice number
        $driver = DB::getDriverName();

        return DB::transaction(function () use ($today, $dateForInvoice, $driver) {
            if ($driver === 'mysql') {
                // MySQL: Use INSERT ... ON DUPLICATE KEY UPDATE for atomic upsert
                DB::statement("
                    INSERT INTO invoice_sequences (type, date, sequence, created_at, updated_at)
                    VALUES ('transaction', ?, 1, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE
                        sequence = sequence + 1,
                        updated_at = NOW()
                ", [$today]);
            } else {
                // SQLite: Use a simpler approach for testing (no concurrent requests in tests)
                // First try to increment existing sequence
                $updated = DB::table('invoice_sequences')
                    ->where('type', 'transaction')
                    ->where('date', $today)
                    ->increment('sequence');

                if (! $updated) {
                    // No existing row, insert new one
                    DB::table('invoice_sequences')->insert([
                        'type' => 'transaction',
                        'date' => $today,
                        'sequence' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Get the updated sequence value
            $sequence = DB::table('invoice_sequences')
                ->where('type', 'transaction')
                ->where('date', $today)
                ->first();

            $seq = $sequence->sequence;

            return 'INV-'.$dateForInvoice.'-'.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
        });
    }
}
