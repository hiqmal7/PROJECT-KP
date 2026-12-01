@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
    <x-page-header title="Tambah Supplier" subtitle="Daftarkan pemasok baru.">
        <x-slot:actions>
            <x-button :href="route('suppliers.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('suppliers.store') }}" class="max-w-xl">
        @csrf
        <div class="card p-6">
            @include('suppliers._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="check">Simpan Supplier</x-button>
            <x-button :href="route('suppliers.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection