@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <x-page-header title="Tambah Produk"
        subtitle="Lengkapi informasi produk baru untuk ditambahkan ke katalog toko."
        :breadcrumb="[
            ['label' => 'Master Data'],
            ['label' => 'Produk', 'href' => route('products.index')],
            ['label' => 'Tambah Produk'],
        ]">
        <x-slot:actions>
            <x-button :href="route('products.index')" variant="outline" icon="arrow-left">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('products.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf

        @if ($errors->any())
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-danger-200 bg-danger-50 px-4 py-3.5 text-sm text-danger-700"
                role="alert">
                <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <div class="min-w-0">
                    <p class="font-semibold">Terjadi {{ $errors->count() }} kesalahan validasi</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @include('products._form')

        <div class="mt-5 flex flex-col gap-3 border-t border-ink-100 pt-5 sm:flex-row sm:justify-end">
            <x-button :href="route('products.index')" variant="outline" icon="x">Batal</x-button>
            <button type="submit" class="btn btn-accent disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="saving" :aria-busy="saving">
                <span x-show="saving" x-cloak><i data-lucide="loader-circle" class="animate-spin"></i></span>
                <span x-show="!saving" x-cloak><i data-lucide="package-check"></i></span>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Produk'"></span>
            </button>
        </div>
    </form>
@endsection
