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

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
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
                        <td colspan="6">
                            <x-empty-state icon="truck" title="Belum ada pengiriman"
                                message="Pengiriman dari transaksi bertipe Dikirim akan tampil di sini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $deliveries->links() }}
    </div>
@endsection