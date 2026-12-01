@extends('layouts.app')

@section('title', 'Edit Akun')

@section('content')
    <x-page-header title="Edit Akun" subtitle="Ubah data akun atau reset password {{ $user->name }}.">
        <x-slot:actions>
            <x-button :href="route('users.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('error'))
        <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700">
            <span class="mt-0.5"><i data-lucide="circle-alert"></i></span>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('users.update', $user) }}" class="max-w-2xl">
        @csrf
        @method('PUT')
        <div class="card p-6">
            @include('users._form')
        </div>
        <div class="mt-5 flex items-center gap-2">
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            <x-button :href="route('users.index')" variant="outline">Batal</x-button>
        </div>
    </form>
@endsection