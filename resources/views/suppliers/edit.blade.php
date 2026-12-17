@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
    <x-page-header title="Edit Supplier"
        subtitle="Perbarui data supplier {{ $supplier->name }}."
        :breadcrumb="[
            ['label' => 'Master Data'],
            ['label' => 'Supplier', 'href' => route('suppliers.index')],
            ['label' => 'Edit Supplier'],
        ]">
        <x-slot:actions>
            <x-button :href="route('suppliers.index')" variant="outline" icon="arrow-left">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="mx-auto max-w-2xl"
        x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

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

        <x-form-section title="Informasi Supplier" icon="truck"
            description="Data identitas dan kontak pemasok barang.">
            @include('suppliers._form')
        </x-form-section>

        <div class="mt-5 flex flex-col gap-3 border-t border-ink-100 pt-5 sm:flex-row sm:justify-end">
            <x-button :href="route('suppliers.index')" variant="outline" icon="x">Batal</x-button>
            <button type="submit" class="btn btn-accent disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="saving" :aria-busy="saving">
                <span x-show="saving" x-cloak><i data-lucide="loader" class="animate-spin"></i></span>
                <span x-show="!saving" x-cloak><i data-lucide="save"></i></span>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
            </button>
        </div>
    </form>
@endsection
