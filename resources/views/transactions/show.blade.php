@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
    @php
        $isPrint = (bool) request('print');
    @endphp

    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            #receipt, #receipt * {
                visibility: visible;
            }
            #receipt {
                position: absolute;
                inset: 0;
                width: 100%;
                max-width: 80mm;
                margin: 0 auto;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Detail Transaksi</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Struk dan informasi transaksi di bawah.</p>
        </div>
        <div class="flex gap-2">
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak Struk</x-button>
            @if (auth()->user()->isKasir())
                <x-button :href="route('transactions.index')" variant="outline">Kembali</x-button>
            @else
                <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
            @endif
        </div>
    </div>

    <div class="no-print mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">No. Invoice</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $transaction->invoice_number }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Waktu</p>
            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $transaction->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Kasir</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $transaction->user->name }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Pembayaran / Jenis</p>
            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-sm font-semibold text-ink-900">
                <x-badge :variant="$transaction->isBon() ? 'warning' : 'neutral'">
                    {{ $transaction->paymentMethodLabel() }}
                </x-badge>
                <x-badge :variant="$transaction->isPaid() ? 'success' : 'warning'" :dot="true">
                    {{ $transaction->paymentStatusLabel() }}
                </x-badge>
                <span class="text-ink-300">/</span>
                @if ($transaction->delivery_type->value === 'dikirim')
                    <x-badge variant="info" :dot="true">Dikirim</x-badge>
                @else
                    <x-badge variant="neutral" :dot="true">Diambil</x-badge>
                @endif
            </div>
        </div>
    </div>

    @if ($transaction->isBon())
        <div class="no-print mb-6 rounded-xl border p-4 {{ $transaction->isPaid() ? 'border-success-200 bg-success-50' : 'border-warning-200 bg-warning-50' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[16px] {{ $transaction->isPaid() ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700' }}">
                        <i data-lucide="notebook-pen"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $transaction->isPaid() ? 'text-success-700' : 'text-warning-700' }}">Catatan Bon / Peminjam</p>
                        @if ($transaction->notes)
                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-ink-800">{{ $transaction->notes }}</p>
                        @else
                            <p class="mt-1 text-sm {{ $transaction->isPaid() ? 'text-success-700' : 'text-warning-700' }}">Belum ada catatan nama peminjam atau jadwal pelunasan.</p>
                        @endif
                        @if ($transaction->isPaid())
                            <p class="mt-2 text-xs font-medium text-success-700">
                                Dilunasi {{ $transaction->paid_at->format('d/m/Y H:i') }}
                                @if ($transaction->paidBy)
                                    oleh {{ $transaction->paidBy->name }}
                                @endif
                            </p>
                        @else
                            <p class="mt-2 text-xs font-medium text-warning-700">Bon belum lunas. Tandai lunas setelah pembayaran diterima.</p>
                        @endif
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2 self-start">
                    <x-badge :variant="$transaction->isPaid() ? 'success' : 'warning'" :dot="true">
                        {{ $transaction->paymentStatusLabel() }}
                    </x-badge>
                    @if (! $transaction->isPaid() && ($transaction->user_id === auth()->id() || auth()->user()->isOwner()))
                        <form action="{{ route('transactions.mark-paid', $transaction) }}" method="POST"
                            data-confirm="Tandai bon ini sudah lunas?">
                            @csrf
                            <x-button type="submit" variant="accent" size="sm" icon="wallet">
                                Tandai Lunas
                            </x-button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($transaction->notes)
        <div class="no-print mb-6 card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Catatan</p>
            <p class="mt-1 whitespace-pre-wrap text-sm text-ink-700">{{ $transaction->notes }}</p>
        </div>
    @endif

    @if ($transaction->isDiambil() && ! $isPrint)
        <div class="no-print mb-6 card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-800">Status Ambil di Toko</h2>
                    <p class="mt-0.5 text-sm text-ink-600">
                        @if ($transaction->isPickedUp())
                            Barang sudah diambil pada {{ $transaction->picked_up_at->format('d/m/Y H:i') }}.
                        @else
                            Barang belum diambil oleh pelanggan.
                        @endif
                    </p>
                    @if ($transaction->isBon())
                        <p class="mt-1 text-xs font-medium {{ $transaction->isPaid() ? 'text-success-700' : 'text-warning-700' }}">
                            @if ($transaction->isPaid())
                                Bon sudah lunas; status pengambilan barang tetap dicatat terpisah.
                            @else
                                Penyerahan barang tidak mengubah status pembayaran bon (Belum Lunas).
                            @endif
                        </p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <x-badge :variant="$transaction->isPickedUp() ? 'success' : 'warning'" :dot="true">
                        {{ $transaction->isPickedUp() ? 'Sudah Diambil' : 'Belum Diambil' }}
                    </x-badge>
                    @if (! $transaction->isPickedUp() && $transaction->user_id === auth()->id())
                        <form action="{{ route('transactions.mark-picked-up', $transaction) }}" method="POST"
                            data-confirm="Tandai barang sudah diambil oleh pelanggan?">
                            @csrf
                            <x-button type="submit" variant="accent" size="sm" icon="package-check">
                                Tandai Sudah Diambil
                            </x-button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="no-print mb-6">
        <x-card title="Ringkasan Pesanan">
            <div class="table-wrap -m-5 rounded-none border-0 shadow-none">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaction->details as $detail)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $detail->product->name }}</td>
                                <td class="text-right">{{ $detail->quantity }}</td>
                                <td class="text-right">{{ number_format($detail->price, 0, ',', '.') }}</td>
                                <td class="text-right font-semibold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right font-semibold">Total</td>
                            <td class="text-right font-bold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>
    </div>

    <div id="receipt" class="mx-auto max-w-2xl rounded-xl border border-dashed border-ink-300 bg-surface p-6">
        <div class="mb-4 border-b border-dashed border-ink-300 pb-4 text-center">
            <h2 class="text-lg font-bold tracking-tight text-slate-900">KAS-SAWARGI</h2>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Toko Bangunan Sawargi Jaya</p>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Struk No. {{ $transaction->invoice_number }}</p>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $transaction->created_at->format('d/m/Y H:i') }}</p>
        </div>

        <table class="w-full text-sm tabular-nums text-ink-800">
            <thead>
                <tr class="border-b border-ink-300 text-left">
                    <th class="py-1">Item</th>
                    <th class="py-1 text-right">Qty</th>
                    <th class="py-1 text-right">Harga</th>
                    <th class="py-1 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaction->details as $detail)
                    <tr>
                        <td class="py-1">{{ $detail->product->name }}</td>
                        <td class="py-1 text-right">{{ $detail->quantity }}</td>
                        <td class="py-1 text-right">{{ number_format($detail->price, 0, ',', '.') }}</td>
                        <td class="py-1 text-right">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-ink-300">
                    <td colspan="3" class="py-2 text-right font-semibold">Total</td>
                    <td class="py-2 text-right font-bold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-4 border-t border-dashed border-ink-300 pt-4 text-sm text-ink-700">
            <p>Kasir: {{ $transaction->user->name }}</p>
            <p>Metode: {{ $transaction->paymentMethodLabel() }}</p>
            <p>Status Bayar: {{ $transaction->paymentStatusLabel() }}</p>
            @if ($transaction->isBon() && $transaction->isPaid())
                <p>Dilunasi: {{ $transaction->paid_at->format('d/m/Y H:i') }}</p>
            @endif
            <p>Jenis: {{ $transaction->isDiambil() ? 'Diambil di Toko' : 'Dikirim' }}</p>
            @if ($transaction->isDiambil())
                <p>Status Ambil: {{ $transaction->isPickedUp() ? 'Sudah Diambil' : 'Belum Diambil' }}</p>
            @endif
            @if ($transaction->delivery)
                <p>Penerima: {{ $transaction->delivery->recipient_name }}</p>
                <p>Alamat: {{ $transaction->delivery->delivery_address }}</p>
            @endif
            @if ($transaction->notes)
                <p class="mt-1 break-words">Catatan: {{ $transaction->notes }}</p>
            @endif
            <p class="mt-4 text-center text-xs sm:text-sm text-slate-500 leading-relaxed">Terima kasih atas kunjungan Anda.</p>
        </div>
    </div>

    @if ($transaction->delivery && ! $isPrint)
        <div class="no-print mt-6 card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-800">Info Pengiriman</h2>
                    <p class="mt-0.5 text-sm text-ink-600">
                        <span class="font-medium">Penerima:</span> {{ $transaction->delivery->recipient_name }} ·
                        <span class="font-medium">Alamat:</span> {{ $transaction->delivery->delivery_address }}
                        @if ($transaction->delivery->driver_name)
                            · <span class="font-medium">Driver:</span> {{ $transaction->delivery->driver_name }}
                        @endif
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <x-badge :variant="$transaction->delivery->status === \App\Enums\DeliveryStatus::Selesai ? 'success' : ($transaction->delivery->status === \App\Enums\DeliveryStatus::Dikirim ? 'info' : 'warning')"
                        :dot="true">
                        {{ $transaction->delivery->status->value }}
                    </x-badge>
                </div>
            </div>
        </div>
    @endif
    @if ($isPrint)
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
@endsection