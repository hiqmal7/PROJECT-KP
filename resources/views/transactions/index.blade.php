@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
    <x-page-header title="Riwayat Transaksi Saya" subtitle="Daftar seluruh transaksi kasir Anda.">
        <x-slot:actions>
            <x-button :href="route('transactions.create')" variant="accent" icon="plus">Transaksi Baru</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Waktu</th>
                    <th>Jumlah Item</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Jenis</th>
                    <th>Status Ambil</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $transaction->invoice_number }}</td>
                        <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $transaction->details->sum('quantity') }}</td>
                        <td class="font-semibold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-badge :variant="$transaction->isBon() ? 'warning' : 'neutral'">
                                    {{ $transaction->paymentMethodLabel() }}
                                </x-badge>
                                <x-badge :variant="$transaction->isPaid() ? 'success' : 'warning'" :dot="true">
                                    {{ $transaction->paymentStatusLabel() }}
                                </x-badge>
                                @if ($transaction->notes)
                                    <span class="cursor-help {{ $transaction->isBon() ? 'text-warning-600' : 'text-ink-400' }}"
                                        title="Catatan: {{ $transaction->notes }}">
                                        <i data-lucide="sticky-note" class="h-3.5 w-3.5"></i>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if ($transaction->delivery_type->value === 'dikirim')
                                <x-badge variant="info" :dot="true">Dikirim</x-badge>
                            @else
                                <x-badge variant="neutral" :dot="true">Diambil</x-badge>
                            @endif
                        </td>
                        <td>
                            @if ($transaction->isDiambil())
                                @if ($transaction->isPickedUp())
                                    <x-badge variant="success" :dot="true">Sudah Diambil</x-badge>
                                @else
                                    <x-badge variant="warning" :dot="true">Belum Diambil</x-badge>
                                @endif
                            @else
                                <span class="text-ink-400">—</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($transaction->isBon() && ! $transaction->isPaid())
                                    <form action="{{ route('transactions.mark-paid', $transaction) }}" method="POST"
                                        data-confirm="Tandai bon ini sudah lunas?">
                                        @csrf
                                        <x-button type="submit" variant="accent" size="sm" icon="wallet">
                                            Tandai Lunas
                                        </x-button>
                                    </form>
                                @endif
                                @if ($transaction->isDiambil() && ! $transaction->isPickedUp())
                                    <form action="{{ route('transactions.mark-picked-up', $transaction) }}" method="POST"
                                        data-confirm="Tandai barang sudah diambil oleh pelanggan?">
                                        @csrf
                                        <x-button type="submit" variant="outline" size="sm" icon="package-check">
                                            Tandai diambil
                                        </x-button>
                                    </form>
                                @endif
                                <x-button :href="route('transactions.show', $transaction)" variant="ghost" size="icon"
                                    icon="eye" aria-label="Lihat detail {{ $transaction->invoice_number }}" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="receipt-text" title="Belum ada transaksi"
                                message="Buat transaksi pertama lewat kasir.">
                                <x-button :href="route('transactions.create')" variant="accent" icon="plus">
                                    Transaksi Baru
                                </x-button>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $transactions->links() }}
    </div>
@endsection