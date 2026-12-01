@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
    <x-page-header title="Edit Supplier" subtitle="Perbarui data supplier {{ $supplier->name }}.">
        <x-slot:actions>
            <x-button :href="route('suppliers.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="max-w-xl">
        @csrf
        @method('PUT')
        <div class="card p-6">
            @include('suppliers._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            <x-button :href="route('suppliers.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection