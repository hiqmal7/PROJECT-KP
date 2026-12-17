@extends('layouts.app')

@section('title', 'Laporan Mutasi Stok')

@section('content')
    @php
        $fromFormat = $from ? $from->format('d/m/Y') : null;
        $toFormat = $to ? $to->format('d/m/Y') : null;
        $period = ($fromFormat ? 'Dari '.$fromFormat.' ' : '').'sampai '.$toFormat;
        $title = 'Laporan Mutasi Stok';
        $resetUrl = route('reports.stock-movements');
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Mutasi Stok</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Rekap mutasi stok pada periode & filter tertentu.</p>
        </div>
        <div class="flex gap-2">
            <x-button :href="route('reports.stock-movements.export', request()->query())" variant="success" icon="download">Unduh Excel</x-button>
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <x-card title="Filter" class="no-print mb-6">
        <x-report-filter
            :action="route('reports.stock-movements')"
            :resetUrl="$resetUrl"
        >
            <div class="min-w-[200px] flex-1">
                <label for="search" class="label">Cari Produk</label>
                <input type="text" name="search" id="search" value="{{ $search }}"
                    class="input" placeholder="Nama produk">
            </div>
            <div class="w-48">
                <label for="product_id" class="label">Produk</label>
                <select name="product_id" id="product_id" class="input">
                    <option value="">Semua Produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" {{ $productId == $product->id ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label for="type" class="label">Tipe</label>
                <select name="type" id="type" class="input">
                    <option value="">Semua Tipe</option>
                    <option value="in" {{ $type && $type->value === 'in' ? 'selected' : '' }}>Masuk</option>
                    <option value="out" {{ $type && $type->value === 'out' ? 'selected' : '' }}>Keluar</option>
                    <option value="rusak" {{ $type && $type->value === 'rusak' ? 'selected' : '' }}>Rusak</option>
                    <option value="hilang" {{ $type && $type->value === 'hilang' ? 'selected' : '' }}>Hilang</option>
                </select>
            </div>
            <div>
                <label for="date_start" class="label">Dari Tanggal</label>
                <input type="date" name="date_start" id="date_start" value="{{ optional($from)->toDateString() }}" class="input">
            </div>
            <div>
                <label for="date_end" class="label">Sampai Tanggal</label>
                <input type="date" name="date_end" id="date_end" value="{{ optional($to)->toDateString() }}" class="input">
            </div>

        </x-report-filter>
    </x-card>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <x-report-summary :items="[
            ['label' => 'Barang Masuk', 'value' => number_format($summary['total_in']), 'bg' => 'success-50', 'border' => 'border-success-200', 'value_class' => 'text-success-700'],
            ['label' => 'Barang Keluar', 'value' => number_format($summary['total_out']), 'bg' => 'info-50', 'border' => 'border-info-200', 'value_class' => 'text-info-700'],
            ['label' => 'Barang Rusak', 'value' => number_format($summary['total_rusak']), 'bg' => 'warning-50', 'border' => 'border-warning-200', 'value_class' => 'text-warning-700'],
            ['label' => 'Barang Hilang', 'value' => number_format($summary['total_hilang']), 'bg' => 'danger-50', 'border' => 'border-danger-200', 'value_class' => 'text-danger-700'],
        ]" />

        <div class="mb-4">
            <h3 class="text-sm sm:text-base font-semibold text-slate-800">Riwayat Mutasi Stok</h3>
        </div>
        <div class="table-wrap table-wrap-sticky table-print-wrap">
            <table class="table table-print">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Produk</th>
                        <th>Petugas</th>
                        <th>Tipe</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Stok Sebelum</th>
                        <th class="text-right">Stok Sesudah</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ $movements->firstItem() + $loop->index }}</td>
                            <td class="font-medium text-ink-900">{{ $movement->product->name }}</td>
                            <td>{{ $movement->user->name }}</td>
                            <td>
                                <x-badge :variant="$movement->type->badgeVariant()" :dot="true">
                                    {{ $movement->type->label() }}
                                </x-badge>
                            </td>
                            <td class="text-right font-semibold">{{ $movement->quantity }}</td>
                            <td class="text-right">{{ $movement->stock_before }}</td>
                            <td class="text-right">{{ $movement->stock_after }}</td>
                            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8">
                                <x-empty-state icon="arrow-down-up" title="Tidak ada data mutasi"
                                    message="Tidak ada mutasi pada filter ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$movements" :show-info="false" />

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection