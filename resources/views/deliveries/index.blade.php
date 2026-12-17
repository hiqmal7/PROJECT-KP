@extends('layouts.app')

@section('title', 'Pengiriman')

@section('content')
    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
        ];
        $statusVariants = [
            'pending' => 'neutral',
            'diproses' => 'info',
            'dikirim' => 'warning',
            'selesai' => 'success',
        ];
    @endphp

    <x-page-header title="Pengiriman" subtitle="Pantauan status pengiriman pelanggan." />

    {{-- Search & Filter --}}
    <x-card class="no-print mb-6">
        <form method="GET" action="{{ route('deliveries.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="relative min-w-[220px] flex-1">
                <label for="search" class="label">Cari Invoice / Penerima</label>
                <span class="pointer-events-none absolute bottom-0 left-3 flex h-11 items-center text-ink-400">
                    <i data-lucide="search"></i>
                </span>
                <input type="text" name="search" id="search" value="{{ $search }}"
                    placeholder="Nomor invoice atau nama penerima..." class="input h-11 pl-10">
            </div>
            <div class="w-40">
                <label for="status" class="label">Status</label>
                <select name="status" id="status" class="input h-11">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date_from" class="label">Dari Tanggal</label>
                <input type="date" name="date_from" id="date_from" value="{{ $dateFrom?->toDateString() }}"
                    class="input h-11">
            </div>
            <div>
                <label for="date_to" class="label">Sampai Tanggal</label>
                <input type="date" name="date_to" id="date_to" value="{{ $dateTo?->toDateString() }}"
                    class="input h-11">
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" icon="filter" class="h-11">Filter</x-button>
                <x-button :href="route('deliveries.index')" variant="outline" class="h-11">Reset</x-button>
            </div>
        </form>
    </x-card>

    {{-- Table --}}
    <div class="table-wrap table-wrap-sticky">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-14 text-center">No</th>
                    <th>No. Invoice</th>
                    <th>Penerima</th>
                    <th>Status</th>
                    <th>Driver</th>
                    <th>Diperbarui</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($deliveries as $delivery)
                    <tr>
                        <td class="text-center">{{ $deliveries->firstItem() + $loop->index }}</td>
                        <td class="font-medium text-ink-900">{{ $delivery->transaction->invoice_number }}</td>
                        <td>{{ $delivery->recipient_name }}</td>
                        <td>
                            <x-badge :variant="$statusVariants[$delivery->status->value] ?? 'neutral'" :dot="true">
                                {{ $statusLabels[$delivery->status->value] ?? $delivery->status->value }}
                            </x-badge>
                        </td>
                        <td>{{ $delivery->driver_name ?? '-' }}</td>
                        <td>{{ $delivery->updated_at->format('d/m/Y H:i') }}</td>
                        <td class="text-right">
                            <x-button :href="route('deliveries.show', $delivery)" variant="ghost" size="icon" icon="eye"
                                aria-label="Lihat detail pengiriman {{ $delivery->transaction->invoice_number }}" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            @if ($search || $status || $dateFrom || $dateTo)
                                <x-empty-state icon="truck" title="Data tidak ditemukan"
                                    message="Tidak ada pengiriman yang sesuai dengan filter Anda." />
                            @else
                                <x-empty-state icon="truck" title="Belum ada pengiriman"
                                    message="Pengiriman dari transaksi bertipe Dikirim akan tampil di sini." />
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($deliveries->total() >= 10)
        <div class="mt-4">
            <x-pagination :paginator="$deliveries" :show-info="false" />
        </div>
    @endif
@endsection