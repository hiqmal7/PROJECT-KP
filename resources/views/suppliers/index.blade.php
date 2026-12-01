@extends('layouts.app')

@section('title', 'Daftar Supplier')

@section('content')
    <x-page-header title="Supplier" subtitle="Kelola pemasok barang toko.">
        <x-slot:actions>
            <x-button :href="route('suppliers.create')" variant="accent" icon="plus">Tambah Supplier</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Telepon</th>
                    <th>Alamat</th>
                    <th class="text-right">Jumlah Barang Masuk</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $supplier->name }}</td>
                        <td>{{ $supplier->phone }}</td>
                        <td>{{ $supplier->address }}</td>
                        <td class="text-right">
                            <x-badge variant="success" :dot="true">{{ $supplier->stock_ins_count }}</x-badge>
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <x-button :href="route('suppliers.edit', $supplier)" variant="ghost" size="icon"
                                    icon="pencil" aria-label="Edit {{ $supplier->name }}" />
                                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
                                    data-confirm="Hapus supplier {{ $supplier->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="icon" icon="trash-2"
                                        class="text-danger-600 hover:bg-danger-50" aria-label="Hapus {{ $supplier->name }}" />
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="warehouse" title="Belum ada supplier"
                                message="Tambahkan pemasok untuk mencatat barang masuk.">
                                <x-button :href="route('suppliers.create')" variant="accent" icon="plus">
                                    Tambah Supplier
                                </x-button>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $suppliers->links() }}
    </div>
@endsection