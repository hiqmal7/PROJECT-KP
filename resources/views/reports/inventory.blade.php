@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
    @php
        $title = 'Laporan Stok';
        $period = 'Per tanggal '.now()->format('d/m/Y');
        $resetUrl = route('reports.inventory');
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Stok</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Sisa stok seluruh produk beserta statusnya.</p>
        </div>
        <div class="flex gap-2">
            <x-button :href="route('reports.inventory.export', request()->query())" variant="success" icon="download">Unduh Excel</x-button>
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <x-card title="Filter" class="no-print mb-6">
        <x-report-filter
            :action="route('reports.inventory')"
            :resetUrl="$resetUrl"
        >
            <div class="min-w-[200px] flex-1">
                <label for="search" class="label">Cari Produk</label>
                <input type="text" name="search" id="search" value="{{ $search }}"
                    class="input" placeholder="Nama produk">
            </div>
            <div class="w-48">
                <label for="category_id" class="label">Kategori</label>
                <select name="category_id" id="category_id" class="input">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ $categoryId == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-40">
                <label for="stock_status" class="label">Status Stok</label>
                <select name="stock_status" id="stock_status" class="input">
                    <option value="all" {{ $stockStatus === 'all' || $stockStatus === '' ? 'selected' : '' }}>Semua</option>
                    <option value="habis" {{ $stockStatus === 'habis' ? 'selected' : '' }}>Habis</option>
                    <option value="menipis" {{ $stockStatus === 'menipis' ? 'selected' : '' }}>Menipis</option>
                    <option value="aman" {{ $stockStatus === 'aman' ? 'selected' : '' }}>Aman</option>
                    <option value="nonaktif" {{ $stockStatus === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

        </x-report-filter>
    </x-card>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <x-report-summary :items="[
            ['label' => 'Total Produk', 'value' => number_format($summary['total_products']), 'bg' => 'brand-50', 'border' => 'border-brand-200', 'value_class' => 'text-brand-700'],
            ['label' => 'Total Stok', 'value' => number_format($summary['total_stock']), 'bg' => 'ink-50', 'border' => 'border-ink-200'],
            ['label' => 'Stok Menipis', 'value' => number_format($summary['critical_count']), 'bg' => 'warning-50', 'border' => 'border-warning-200', 'value_class' => 'text-warning-700'],
            ['label' => 'Stok Habis', 'value' => number_format($summary['empty_count']), 'bg' => 'danger-50', 'border' => 'border-danger-200', 'value_class' => 'text-danger-700'],
        ]" />

        @if ($summary['critical_count'] > 0 || $summary['empty_count'] > 0)
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-warning-200 bg-warning-50 p-4">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-warning-100 text-[16px] text-warning-700">
                    <i data-lucide="triangle-alert"></i>
                </span>
                <div>
                    <p class="text-sm font-semibold text-warning-800">
                        Perhatian: {{ $summary['critical_count'] }} produk stok menipis, {{ $summary['empty_count'] }} produk stok habis
                    </p>
                    <p class="text-[13px] text-warning-700">Segera lakukan restock pada produk-produk tersebut.</p>
                </div>
            </div>
        @endif

        <div class="mb-4">
            <h3 class="text-sm sm:text-base font-semibold text-slate-800">Daftar Produk</h3>
        </div>
        <div class="table-wrap table-wrap-sticky table-print-wrap">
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
                        <tr class="{{ $product->is_active && $product->isLowStock() ? 'bg-warning-50/60' : ($product->stock === 0 ? 'bg-danger-50/30' : '') }}">
                            <td>{{ $products->firstItem() + $loop->index }}</td>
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
                            <td colspan="9" class="px-4 py-8">
                                <x-empty-state icon="boxes" title="Belum ada produk terdaftar" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$products" :show-info="false" />

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection