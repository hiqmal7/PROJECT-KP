@extends('layouts.app')

@section('title', 'Daftar Produk')

@section('content')
    <x-page-header title="Produk" subtitle="Kelola daftar produk, supplier, dan batas stok aman.">
        <x-slot:actions>
            <x-button :href="route('products.create')" variant="accent" icon="plus">Tambah Produk</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('products.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[220px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                    <i data-lucide="search"></i>
                </span>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama produk..."
                    class="input pl-10">
            </div>
            <x-button type="submit" icon="search">Cari</x-button>
            @if ($search)
                <x-button :href="route('products.index')" variant="ghost" icon="x">Reset</x-button>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Supplier</th>
                    <th class="text-right">Stok</th>
                    <th class="text-right">Batas Aman</th>
                    <th class="text-right">Harga</th>
                    <th>Satuan</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr class="{{ $product->is_active ? '' : 'opacity-60' }}">
                        <td class="font-medium text-ink-900">{{ $product->name }}</td>
                        <td>{{ $product->category?->name }}</td>
                        <td>{{ $product->supplier?->name ?? '—' }}</td>
                        <td class="text-right">
                            @if ($product->isStockCritical())
                                <x-badge :variant="$product->stock === 0 ? 'danger' : 'warning'" :dot="true">{{ $product->stock }}</x-badge>
                            @else
                                {{ $product->stock }}
                            @endif
                        </td>
                        <td class="text-right">{{ $product->safety_stock_limit }}</td>
                        <td class="text-right font-semibold">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                        <td>{{ $product->unit }}</td>
                        <td>
                            @if ($product->is_active)
                                <x-badge variant="success" :dot="true">Aktif</x-badge>
                            @else
                                <x-badge variant="neutral" :dot="true">Nonaktif</x-badge>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <x-button :href="route('products.edit', $product)" variant="ghost" size="icon"
                                    icon="pencil" aria-label="Edit {{ $product->name }}" />
                                @if ($product->is_active)
                                    <form method="POST" action="{{ route('products.destroy', $product) }}"
                                        data-confirm="Nonaktifkan produk {{ $product->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" size="icon" icon="trash-2"
                                            class="text-danger-600 hover:bg-danger-50" aria-label="Nonaktifkan {{ $product->name }}" />
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('products.activate', $product) }}"
                                        data-confirm="Aktifkan kembali produk {{ $product->name }}?">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="ghost" size="icon" icon="check-circle"
                                            class="text-success-600 hover:bg-success-50" aria-label="Aktifkan {{ $product->name }}" />
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-empty-state icon="package" title="Belum ada produk terdaftar"
                                message="Tambahkan produk pertama Anda.">
                                <x-button :href="route('products.create')" variant="accent" icon="plus">
                                    Tambah Produk
                                </x-button>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>
@endsection