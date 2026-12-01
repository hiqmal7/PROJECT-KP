@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
    <x-page-header title="Edit Kategori" subtitle="Perbarui kategori {{ $category->name }}.">
        <x-slot:actions>
            <x-button :href="route('categories.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('categories.update', $category) }}" class="max-w-xl">
        @csrf
        @method('PUT')
        <div class="card p-6">
            @include('categories._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            <x-button :href="route('categories.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection