@extends('layouts.app')

@section('title', 'Barang Masuk')

@section('content')
    <x-page-header title="Riwayat Barang Masuk" subtitle="Daftar dokumen penerimaan barang dari supplier.">
        @if (auth()->user()->isPramuniaga())
            <x-slot:actions>
                <x-button :href="route('stock-ins.create')" variant="accent" icon="package-plus">
                    Catat Barang Masuk
                </x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Dokumen</th>
                    <th>Waktu</th>
                    <th>Supplier</th>
                    <th>Total Item</th>
                    <th>Petugas</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stockIns as $stockIn)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $stockIn->invoice_number }}</td>
                        <td>{{ $stockIn->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $stockIn->supplier->name }}</td>
                        <td>
                            <x-badge variant="success" :dot="true">{{ $stockIn->total_items }} item</x-badge>
                        </td>
                        <td>{{ $stockIn->user->name }}</td>
                        <td class="text-right">
                            <x-button :href="route('stock-ins.show', $stockIn)" variant="ghost" size="icon" icon="eye"
                                aria-label="Lihat detail {{ $stockIn->invoice_number }}" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="package" title="Belum ada barang masuk"
                                message="Dokumen barang masuk akan tampil di sini.">
                                @if (auth()->user()->isPramuniaga())
                                    <x-button :href="route('stock-ins.create')" variant="accent" icon="package-plus">
                                        Catat Barang Masuk
                                    </x-button>
                                @endif
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $stockIns->links() }}
    </div>
@endsection