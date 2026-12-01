@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
    @php
        $title = 'Laporan Stok';
        $period = 'Per tanggal '.now()->format('d/m/Y');
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Stok</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Sisa stok seluruh produk beserta statusnya.</p>
        </div>
        <div class="flex gap-2">
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <div class="mb-6 flex items-start gap-3 rounded-xl border border-warning-200 bg-warning-50 p-4">
            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-warning-100 text-[16px] text-warning-700">
                <i data-lucide="triangle-alert"></i>
            </span>
            <div>
                <p class="text-sm font-semibold text-warning-800">Stok Menipis ({{ number_format($criticalProducts->count(), 0, ',', '.') }} produk)</p>
                <p class="text-[13px] text-warning-700">Produk dengan stok yang sudah berada di batas minimum atau di bawahnya.</p>
            </div>
        </div>

        <div class="table-wrap rounded-lg">
            <table class="table table-print">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th class="text-right">Stok Tersedia</th>
                        <th class="text-right">Stok Rusak</th>
                        <th class="text-right">Minimum</th>
                        <th>Satuan</th>
                        <th class="text-right">Harga</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                    <tr class="{{ $product->is_active && $product->isLowStock() ? 'bg-warning-50/60' : '' }}">
                        <td>{{ $loop->iteration }}</td>
                        <td class="font-medium text-ink-900">{{ $product->name }}</td>
                        <td>{{ $product->category?->name }}</td>
                        <td class="text-right font-semibold">{{ number_format($product->stock, 0, ',', '.') }}</td>
                        <td class="text-right {{ (int) ($product->rusak_quantity ?? 0) > 0 ? 'font-semibold text-danger-600' : '' }}">
                            {{ number_format((int) ($product->rusak_quantity ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="text-right">{{ number_format($product->minimum_stock, 0, ',', '.') }}</td>
                        <td>{{ $product->unit }}</td>
                        <td class="text-right">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                        <td>
                            @if ($product->stock === 0)
                                <x-badge variant="danger" :dot="true">Habis</x-badge>
                            @elseif ($product->isLowStock())
                                <x-badge variant="warning" :dot="true">Menipis</x-badge>
                            @elseif ($product->is_active)
                                <x-badge variant="success" :dot="true">Aman</x-badge>
                            @else
                                <x-badge variant="neutral" :dot="true">Nonaktif</x-badge>
                            @endif
                        </td>
                    </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state icon="boxes" title="Belum ada produk terdaftar" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection