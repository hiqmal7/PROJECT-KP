@extends('layouts.app')

@section('title', 'Stok Barang')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Stok Barang</h1>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Jumlah barang yang ada dan yang rusak di gudang.</p>
    </div>

    <x-stock-summary-cards :summary="$summary" />

    <x-card class="mt-6" title="Daftar Stok" subtitle="Urut berdasarkan stok paling sedikit">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            @php
                $pillBase = 'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium tabular-nums transition-colors duration-150';
                $pillActive = 'bg-slate-900 text-white shadow-card';
                $pillIdle = 'bg-ink-100 text-ink-700 hover:bg-ink-200';
            @endphp
            <a href="{{ route('stocks.index') }}"
                class="{{ $pillBase }} {{ $filter === null ? $pillActive : $pillIdle }}">
                Semua ({{ number_format($allCount, 0, ',', '.') }})
            </a>
            <a href="{{ route('stocks.index', ['filter' => 'menipis']) }}"
                class="{{ $pillBase }} {{ $filter === 'menipis' ? $pillActive : $pillIdle }}">
                Menipis ({{ number_format($lowStockCount, 0, ',', '.') }})
            </a>
            <a href="{{ route('stocks.index', ['filter' => 'rusak']) }}"
                class="{{ $pillBase }} {{ $filter === 'rusak' ? $pillActive : $pillIdle }}">
                Ada yang rusak ({{ number_format($damagedCount, 0, ',', '.') }})
            </a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-14 text-center">No</th>
                        <th>Produk</th>
                        <th class="text-right">Tersedia</th>
                        <th class="text-right">Rusak</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $rusak = (int) ($product->rusak_quantity ?? 0);
                            $status = $product->stockStatus();
                        @endphp
                        <tr>
                            <td class="text-center">{{ $products->firstItem() + $loop->index }}</td>
                            <td>
                                <p class="font-medium text-ink-900">{{ $product->name }}</p>
                                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $product->category?->name }} · {{ $product->unit }}</p>
                            </td>
                            <td class="text-right font-semibold">
                                {{ number_format($product->stock, 0, ',', '.') }} {{ $product->unit }}
                            </td>
                            <td class="text-right {{ $rusak > 0 ? 'font-semibold text-danger-600' : 'text-slate-500' }}">
                                {{ number_format($rusak, 0, ',', '.') }}
                            </td>
                            <td>
                                @if ($status === 'habis')
                                    <x-badge variant="danger" :dot="true">Habis</x-badge>
                                @elseif ($status === 'menipis')
                                    <x-badge variant="warning" :dot="true">Menipis</x-badge>
                                @else
                                    <x-badge variant="success" :dot="true">Aman</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="boxes" title="Belum ada produk terdaftar" message="Belum ada data produk untuk ditampilkan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-xs sm:text-sm text-slate-500 leading-relaxed">Barang rusak dicatat oleh Pramuniaga lewat menu Barang Rusak.</p>

        @if ($products->total() >= 10)
            <div class="mt-4">
                <x-pagination :paginator="$products" :show-info="false" />
            </div>
        @endif
    </x-card>
@endsection
