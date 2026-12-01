@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <x-page-header title="Tambah Kategori" subtitle="Buat kelompok produk baru.">
        <x-slot:actions>
            <x-button :href="route('categories.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('categories.store') }}" class="max-w-xl">
        @csrf
        <div class="card p-6">
            @include('categories._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="check">Simpan Kategori</x-button>
            <x-button :href="route('categories.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection