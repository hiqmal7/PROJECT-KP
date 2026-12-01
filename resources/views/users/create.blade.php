@extends('layouts.app')

@section('title', 'Tambah Akun')

@section('content')
    <x-page-header title="Tambah Akun" subtitle="Buat akun baru untuk kasir, pramuniaga, atau owner.">
        <x-slot:actions>
            <x-button :href="route('users.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('users.store') }}" class="max-w-2xl">
        @csrf
        <div class="card p-6">
            @include('users._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="user-plus">Simpan Akun</x-button>
            <x-button :href="route('users.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection