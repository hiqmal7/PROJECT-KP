@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    @php
        $fromFormat = $from ? $from->format('d/m/Y') : null;
        $period = ($fromFormat ? 'Dari '.$fromFormat.' ' : '').'sampai '.$to->format('d/m/Y');
        $title = 'Laporan Penjualan';
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Penjualan</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Rekap penjualan pada rentang tanggal tertentu.</p>
        </div>
        <div class="flex gap-2">
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <x-card title="Periode" class="no-print mb-6">
        <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-wrap items-end gap-3">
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
            <x-button type="submit" icon="filter">Filter</x-button>
        </form>
    </x-card>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-ink-200 bg-ink-50/50 p-5">
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Total Transaksi</p>
                <p class="kpi-value">{{ number_format($summary['transactions']) }}</p>
            </div>
            <div class="rounded-xl border border-ink-200 bg-success-50 p-5">
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Total Pendapatan</p>
                <p class="kpi-value">Rp {{ number_format($summary['revenue']) }}</p>
            </div>
        </div>

        <h2 class="mb-3 text-sm sm:text-base font-semibold uppercase tracking-wide text-slate-500">Penjualan per Hari</h2>
        <div class="table-wrap rounded-lg">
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
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-medium text-ink-900">{{ $row->sale_date }}</td>
                            <td class="text-right">{{ number_format($row->total_transactions) }}</td>
                            <td class="text-right font-semibold">Rp {{ number_format($row->total_revenue) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-empty-state icon="bar-chart-3" title="Tidak ada data penjualan"
                                    message="Tidak ada transaksi pada rentang tanggal ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection