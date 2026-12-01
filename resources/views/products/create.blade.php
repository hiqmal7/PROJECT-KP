@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <x-page-header title="Tambah Produk" subtitle="Isi informasi produk baru.">
        <x-slot:actions>
            <x-button :href="route('products.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('products.store') }}" class="max-w-2xl">
        @csrf
        <div class="card p-6">
            @include('products._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="package-check">Simpan Produk</x-button>
            <x-button :href="route('products.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection