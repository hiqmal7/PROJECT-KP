@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
    <x-page-header title="Edit Produk" subtitle="Perbarui informasi produk {{ $product->name }}.">
        <x-slot:actions>
            <x-button :href="route('products.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('products.update', $product) }}" class="max-w-2xl">
        @csrf
        @method('PUT')
        <div class="card p-6">
            @include('products._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            <x-button :href="route('products.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection