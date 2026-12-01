@extends('layouts.app')

@section('title', 'Detail Barang Masuk')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Detail Barang Masuk</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Dokumen penerimaan barang dari supplier.</p>
        </div>
        <x-button :href="route('stock-ins.index')" variant="outline">Kembali</x-button>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">No. Dokumen</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $stockIn->invoice_number }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Waktu</p>
            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $stockIn->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Supplier</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $stockIn->supplier->name }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Petugas</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $stockIn->user->name }}</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-right">Harga Beli (Rp)</th>
                    <th class="text-right">Subtotal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stockIn->details as $detail)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $detail->product->name }}</td>
                        <td class="text-right">{{ $detail->quantity }}</td>
                        <td class="text-right">{{ number_format($detail->price, 0, ',', '.') }}</td>
                        <td class="text-right font-semibold">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="package" title="Tidak ada item" message="Dokumen ini kosong." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right font-semibold">Total Item</td>
                    <td class="text-right font-bold">{{ $stockIn->total_items }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection