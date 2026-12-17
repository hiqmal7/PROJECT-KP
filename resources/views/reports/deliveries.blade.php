@extends('layouts.app')

@section('title', 'Laporan Pengiriman')

@section('content')
    @php
        $title = 'Laporan Pengiriman';
        $period = 'Per tanggal '.now()->format('d/m/Y');
        $statusVariants = [
            'pending' => 'neutral',
            'diproses' => 'info',
            'dikirim' => 'warning',
            'selesai' => 'success',
        ];
        $statusLabels = [
            'pending' => 'Menunggu',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
        ];
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Pengiriman</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Rekap pengiriman pada status tertentu.</p>
        </div>
        <div class="flex gap-2">
            <x-button :href="route('reports.deliveries.export', request()->query())" variant="success" icon="download">Unduh Excel</x-button>
            <x-button type="button" variant="primary" icon="printer" onclick="window.print()">Cetak PDF</x-button>
            <x-button :href="route('dashboard')" variant="outline">Kembali</x-button>
        </div>
    </div>

    <x-card title="Filter Status" class="no-print mb-6">
        <form method="GET" action="{{ route('reports.deliveries') }}" class="flex flex-wrap items-end gap-3">
            <div class="w-56">
                <label for="status" class="label">Status</label>
                <select name="status" id="status" class="input">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <x-button type="submit" icon="filter">Filter</x-button>
        </form>
    </x-card>

    <div id="report" class="card p-4 sm:p-6">
        @include('reports._header', ['title' => $title, 'period' => $period])

        <div class="table-wrap rounded-lg">
            <table class="table table-print">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Invoice</th>
                        <th>Penerima</th>
                        <th>Alamat</th>
                        <th>Driver</th>
                        <th>Status</th>
                        <th>Kasir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deliveries as $delivery)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-medium text-ink-900">{{ $delivery->transaction->invoice_number }}</td>
                            <td>{{ $delivery->recipient_name }}</td>
                            <td>{{ $delivery->delivery_address }}</td>
                            <td>{{ $delivery->driver_name ?? '-' }}</td>
                            <td>
                                <x-badge :variant="$statusVariants[$delivery->status->value] ?? 'neutral'" :dot="true">
                                    {{ $statusLabels[$delivery->status->value] ?? $delivery->status->value }}
                                </x-badge>
                            </td>
                            <td>{{ $delivery->transaction->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="truck" title="Tidak ada data pengiriman"
                                    message="Tidak ada pengiriman pada filter ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-6 text-xs text-right text-slate-500">Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</p>

        <x-pagination :paginator="$deliveries" :show-info="false" />
    </div>
@endsection