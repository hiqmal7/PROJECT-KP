@extends('layouts.app')

@section('title', 'Barang Masuk')

@section('content')
    <x-page-header title="Riwayat Barang Masuk" subtitle="Daftar dokumen penerimaan barang dari supplier.">
        @if (auth()->user()->isPramuniaga())
            <x-slot:actions>
                <x-button :href="route('stock-ins.create')" variant="accent" icon="package-plus">
                    Catat Barang Masuk
                </x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Search & Filter --}}
    <x-card class="no-print mb-6">
        <form method="GET" action="{{ route('stock-ins.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="relative min-w-[220px] flex-1">
                <label for="search" class="label">Cari Invoice / Supplier</label>
                <span class="pointer-events-none absolute bottom-0 left-3 flex h-11 items-center text-ink-400">
                    <i data-lucide="search"></i>
                </span>
                <input type="text" name="search" id="search" value="{{ $search }}"
                    placeholder="Nomor invoice atau nama supplier..." class="input h-11 pl-10">
            </div>
            <div class="w-56">
                <label for="supplier_id" class="label">Supplier</label>
                <select name="supplier_id" id="supplier_id" class="input h-11">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ $supplierId == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date_from" class="label">Dari Tanggal</label>
                <input type="date" name="date_from" id="date_from"
                    value="{{ $dateFrom instanceof \Illuminate\Support\Carbon ? $dateFrom->toDateString() : (is_string($dateFrom) ? $dateFrom : '') }}"
                    class="input h-11">
            </div>
            <div>
                <label for="date_to" class="label">Sampai Tanggal</label>
                <input type="date" name="date_to" id="date_to"
                    value="{{ $dateTo instanceof \Illuminate\Support\Carbon ? $dateTo->toDateString() : (is_string($dateTo) ? $dateTo : '') }}"
                    class="input h-11">
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" icon="filter" class="h-11">Filter</x-button>
                <x-button :href="route('stock-ins.index')" variant="outline" class="h-11">Reset</x-button>
            </div>
        </form>
    </x-card>

    {{-- Table --}}
    <div class="table-wrap table-wrap-sticky">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-14 text-center">No</th>
                    <th>No. Dokumen</th>
                    <th>Waktu</th>
                    <th>Supplier</th>
                    <th>Total Item</th>
                    <th>Petugas</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stockIns as $stockIn)
                    <tr>
                        <td class="text-center">{{ $stockIns->firstItem() + $loop->index }}</td>
                        <td class="font-medium text-ink-900">{{ $stockIn->invoice_number }}</td>
                        <td>{{ $stockIn->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $stockIn->supplier->name }}</td>
                        <td>
                            <x-badge variant="success" :dot="true">{{ $stockIn->total_items }} item</x-badge>
                        </td>
                        <td>{{ $stockIn->user->name }}</td>
                        <td class="text-right">
                            <x-button :href="route('stock-ins.show', $stockIn)" variant="ghost" size="icon" icon="eye"
                                aria-label="Lihat detail {{ $stockIn->invoice_number }}" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            @if ($search || $supplierId || $dateFrom || $dateTo)
                                <x-empty-state icon="package" title="Data tidak ditemukan"
                                    message="Tidak ada dokumen barang masuk yang sesuai dengan filter Anda." />
                            @else
                                <x-empty-state icon="package" title="Belum ada barang masuk"
                                    message="Dokumen barang masuk akan tampil di sini.">
                                    @if (auth()->user()->isPramuniaga())
                                        <x-button :href="route('stock-ins.create')" variant="accent" icon="package-plus">
                                            Catat Barang Masuk
                                        </x-button>
                                    @endif
                                </x-empty-state>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($stockIns->total() >= 10)
        <div class="mt-4">
            <x-pagination :paginator="$stockIns" :show-info="false" />
        </div>
    @endif
@endsection