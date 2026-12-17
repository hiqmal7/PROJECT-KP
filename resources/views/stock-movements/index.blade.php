@extends('layouts.app')

@section('title', 'Mutasi Stok')

@section('content')
    @php
        $pillQuery = collect(request()->query())
            ->filter(fn ($value) => is_scalar($value) && $value !== '')
            ->except(['jenis', 'type', 'page'])
            ->all();
        $pillBase = 'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors duration-150';
        $pillActive = 'bg-slate-900 text-white shadow-card';
        $pillIdle = 'bg-ink-100 text-ink-700 hover:bg-ink-200';

        $pills = [
            'all' => ['label' => 'Semua', 'value' => null],
            'in' => ['label' => 'Masuk', 'value' => 'in'],
            'out' => ['label' => 'Keluar', 'value' => 'out'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Mutasi Stok</h1>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Aktivitas barang masuk dan keluar stok seluruh produk.</p>
    </div>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('stock-movements.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="relative min-w-[220px] flex-1">
                <label for="q" class="label">Cari produk</label>
                <span class="pointer-events-none absolute bottom-0 left-3 flex h-11 items-center text-ink-400">
                    <i data-lucide="search"></i>
                </span>
                <input type="text" name="q" id="q" value="{{ $search }}"
                    placeholder="Ketik nama produk..." class="input h-11 pl-10">
            </div>
            <div>
                <label for="date_from" class="label">Dari tanggal</label>
                <input type="date" name="date_from" id="date_from" value="{{ $dateFrom?->toDateString() }}"
                    class="input h-11">
            </div>
            <div>
                <label for="date_to" class="label">Sampai tanggal</label>
                <input type="date" name="date_to" id="date_to" value="{{ $dateTo?->toDateString() }}"
                    class="input h-11">
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" icon="filter" class="h-11">Filter</x-button>
                <x-button :href="route('stock-movements.index')" variant="outline" class="h-11">Reset</x-button>
            </div>
        </form>
    </x-card>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach ($pills as $key => $pill)
            <a href="{{ route('stock-movements.index', $pill['value'] ? array_merge($pillQuery, ['jenis' => $pill['value']]) : $pillQuery) }}"
                class="{{ $pillBase }} {{ $jenis === $pill['value'] ? $pillActive : $pillIdle }}">
                {{ $pill['label'] }} ({{ number_format($counts[$key], 0, ',', '.') }})
            </a>
        @endforeach
    </div>

    <div class="table-wrap table-wrap-sticky">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-14 text-center">No</th>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-right">Stok Akhir</th>
                    <th>Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                    @php
                        $type = $movement->type;
                        $quantityClass = $type->isIncoming() ? 'text-success-700' : 'text-ink-700';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $movements->firstItem() + $loop->index }}</td>
                        <td>
                            <p class="font-medium text-ink-900">{{ $movement->created_at->format('d/m/Y') }}</p>
                            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $movement->created_at->format('H:i') }}</p>
                        </td>
                        <td class="font-medium text-ink-900">{{ $movement->product?->name }}</td>
                        <td>
                            <x-badge :variant="$type->badgeVariant()" :dot="true">
                                {{ $type->label() }}
                            </x-badge>
                        </td>
                        <td class="text-right font-semibold {{ $quantityClass }}">
                            {{ $type->isIncoming() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', '.') }}
                        </td>
                        <td class="text-right">{{ number_format($movement->stock_after, 0, ',', '.') }}</td>
                        <td>{{ $movement->user?->name }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="arrow-down-up" title="Tidak ada mutasi"
                                message="Tidak ada mutasi yang cocok dengan filter ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <x-pagination :paginator="$movements" :show-info="false" />
    </div>
@endsection