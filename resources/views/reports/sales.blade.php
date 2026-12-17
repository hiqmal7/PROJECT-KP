@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    @php
        $fromFormat = $from ? $from->format('d/m/Y') : null;
        $toFormat = $to ? $to->format('d/m/Y') : null;
        $period = ($fromFormat ? 'Dari '.$fromFormat.' ' : '').'sampai '.$toFormat;
        $title = 'Laporan Penjualan';
        $resetUrl = route('reports.sales');
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Penjualan</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Rekap penjualan pada rentang tanggal tertentu.</p>
        </div>
        <div class="flex gap-2">
            <x-button :href="route('reports.sales.export', request()->query())" variant="success" icon="download">Unduh Excel</x-button>
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <x-card title="Filter" class="no-print mb-6">
        <x-report-filter
            :action="route('reports.sales')"
            :resetUrl="$resetUrl"
        >
            <div class="min-w-[200px] flex-1">
                <label for="search" class="label">Cari Invoice / Kasir</label>
                <input type="text" name="search" id="search" value="{{ $search }}"
                    class="input" placeholder="Nomor invoice atau nama kasir">
            </div>
            <div class="w-40">
                <label for="payment_method" class="label">Metode Bayar</label>
                <select name="payment_method" id="payment_method" class="input">
                    <option value="">Semua</option>
                    <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Tunai</option>
                    <option value="transfer" {{ $paymentMethod === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="bon" {{ $paymentMethod === 'bon' ? 'selected' : '' }}>Bon/Kredit</option>
                </select>
            </div>
            <div>
                <label for="date_start" class="label">Dari Tanggal</label>
                <input type="date" name="date_start" id="date_start" value="{{ optional($from)->toDateString() }}"
                    class="input">
            </div>
            <div>
                <label for="date_end" class="label">Sampai Tanggal</label>
                <input type="date" name="date_end" id="date_end" value="{{ optional($to)->toDateString() }}"
                    class="input">
            </div>

        </x-report-filter>
    </x-card>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <x-report-summary :items="[
            ['label' => 'Total Transaksi', 'value' => number_format($summary['transactions']), 'bg' => 'ink-50', 'border' => 'border-ink-200'],
            ['label' => 'Total Pendapatan', 'value' => 'Rp ' . number_format($summary['revenue']), 'bg' => 'success-50', 'border' => 'border-success-200', 'value_class' => 'text-success-700'],
            ['label' => 'Rata-rata/Transaksi', 'value' => $summary['transactions'] > 0 ? 'Rp ' . number_format($summary['revenue'] / $summary['transactions']) : 'Rp 0', 'bg' => 'info-50', 'border' => 'border-info-200', 'value_class' => 'text-info-700'],
            ['label' => 'Hari Transaksi', 'value' => $dailySales->total() . ' hari', 'bg' => 'brand-50', 'border' => 'border-brand-200', 'value_class' => 'text-brand-700'],
        ]" />

        <div class="mb-4">
            <h3 class="text-sm sm:text-base font-semibold text-slate-800">Penjualan per Hari</h3>
        </div>
        <div class="table-wrap table-wrap-sticky table-print-wrap">
            <table class="table table-print">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th class="text-right">Jumlah Transaksi</th>
                        <th class="text-right">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dailySales as $row)
                        <tr>
                            <td>{{ $dailySales->firstItem() + $loop->index }}</td>
                            <td class="font-medium text-ink-900">{{ $row->sale_date }}</td>
                            <td class="text-right">{{ number_format($row->total_transactions) }}</td>
                            <td class="text-right font-semibold">Rp {{ number_format($row->total_revenue) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8">
                                <x-empty-state icon="bar-chart-3" title="Tidak ada data penjualan"
                                    message="Tidak ada transaksi pada rentang tanggal ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($dailySales->total() >= 10)
            <div class="mt-4">
                <x-pagination :paginator="$dailySales" :show-info="false" />
            </div>
        @endif

        <div class="mb-4 mt-6">
            <h3 class="text-sm sm:text-base font-semibold text-slate-800">Daftar Transaksi</h3>
        </div>
        <div class="table-wrap table-wrap-sticky table-print-wrap">
            <table class="table table-print">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Invoice</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th class="text-right">Total</th>
                        <th>Metode Bayar</th>
                        <th>Jenis</th>
                        <th>Status Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $row)
                        <tr>
                            <td>{{ $transactions->firstItem() + $loop->index }}</td>
                            <td class="font-medium text-ink-900">{{ $row->invoice_number }}</td>
                            <td>{{ $row->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $row->user->name }}</td>
                            <td class="text-right font-semibold">Rp {{ number_format($row->total_price) }}</td>
                            <td>
                                <x-badge :variant="$row->payment_method === 'cash' ? 'success' : ($row->payment_method === 'transfer' ? 'info' : 'warning')" :dot="true">
                                    {{ $row->paymentMethodLabel() }}
                                </x-badge>
                            </td>
                            <td>
                                <x-badge :variant="$row->delivery_type->value === 'dikirim' ? 'info' : 'neutral'" :dot="true">
                                    {{ $row->delivery_type->value === 'dikirim' ? 'Dikirim' : 'Diambil' }}
                                </x-badge>
                            </td>
                            <td>
                                @if ($row->isBon())
                                    <x-badge variant="warning" :dot="true">Belum Lunas</x-badge>
                                @else
                                    <x-badge variant="success" :dot="true">Lunas</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8">
                                <x-empty-state icon="shopping-bag" title="Tidak ada transaksi"
                                    message="Tidak ada transaksi yang sesuai filter." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->total() >= 10)
            <div class="mt-4">
                <x-pagination :paginator="$transactions" :show-info="false" />
            </div>
        @endif

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection