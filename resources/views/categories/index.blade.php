@extends('layouts.app')

@section('title', 'Daftar Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompokkan produk agar mudah dikelola.">
        <x-slot:actions>
            <x-button :href="route('categories.create')" variant="accent" icon="plus">Tambah Kategori</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="text-right">Jumlah Produk</th>
                    <th>Deskripsi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $category->name }}</td>
                        <td class="text-right">
                            <x-badge variant="neutral">{{ $category->products_count }}</x-badge>
                        </td>
                        <td>{{ $category->description }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <x-button :href="route('categories.edit', $category)" variant="ghost" size="icon"
                                    icon="pencil" aria-label="Edit {{ $category->name }}" />
                                <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                    data-confirm="Hapus kategori {{ $category->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="icon" icon="trash-2"
                                        class="text-danger-600 hover:bg-danger-50" aria-label="Hapus {{ $category->name }}" />
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="tag" title="Belum ada kategori"
                                message="Buat kategori pertama untuk menata produk.">
                                <x-button :href="route('categories.create')" variant="accent" icon="plus">
                                    Tambah Kategori
                                </x-button>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $categories->links() }}
    </div>
@endsection