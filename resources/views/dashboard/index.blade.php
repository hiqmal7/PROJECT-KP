@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Hai, {{ $user->name }} 👋
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">
                @if ($user->isOwner())
                    Ringkasan operasional toko hari ini.
                @elseif ($user->isKasir())
                    Aktivitas transaksi kasir Anda baru-baru ini.
                @else
                    Pantauan stok dan mutasi barang gudang.
                @endif
            </p>
        </div>

        @if (isset($totalProducts) || isset($todayTransactions) || isset($todayRevenue) || isset($totalPendapatan))
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @isset($totalProducts)
                    <a href="{{ route('products.index') }}" class="card p-5 transition-shadow hover:shadow-card"
                        aria-label="Lihat master data produk">
                        <div class="flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-[18px] text-brand-700">
                                <i data-lucide="package"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Produk Aktif</p>
                                <p class="kpi-value">{{ number_format($totalProducts, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </a>
                @endisset

                @isset($todayTransactions)
                    <div class="card p-5">
                        <div class="flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-accent-100 text-[18px] text-accent-700">
                                <i data-lucide="shopping-bag"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Transaksi Hari Ini</p>
                                <p class="kpi-value">{{ number_format($todayTransactions, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                @endisset

                @isset($todayRevenue)
                    <div class="card p-5">
                        <div class="flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-success-50 text-[18px] text-success-600">
                                <i data-lucide="banknote"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Pendapatan Hari Ini</p>
                                <p class="kpi-value">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                @endisset

                @isset($totalPendapatan)
                    <div class="card relative p-5" x-data="{
                        open: false,
                        period: 'minggu',
                        values: {
                            minggu: @js((float) $pendapatanMingguIni),
                            bulan: @js((float) $pendapatanBulanIni),
                            semua: @js((float) $totalPendapatan),
                        },
                        labels: {
                            minggu: 'Total 7 hari terakhir',
                            bulan: 'Total bulan ini',
                            semua: 'Total keseluruhan',
                        },
                        fmt(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); },
                    }">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 flex-1 items-center gap-4">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-info-100 text-[18px] text-info-700">
                                    <i data-lucide="trending-up"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Pendapatan Periode</p>
                                    <p class="mt-0.5 whitespace-nowrap text-xl font-bold tabular-nums text-slate-900 xl:text-2xl"
                                        x-text="fmt(values[period])"></p>
                                    <p class="mt-0.5 text-xs sm:text-sm text-slate-500 leading-relaxed" x-text="labels[period]"></p>
                                </div>
                            </div>

                            {{-- Mini dropdown pill filter periode --}}
                            <div class="relative shrink-0" @click.outside="open = false">
                                <button type="button" @click="open = !open" aria-haspopup="listbox"
                                    :aria-expanded="open" aria-label="Filter periode pendapatan"
                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-200">
                                    <span
                                        x-text="period === 'minggu' ? 'Minggu Ini' : period === 'bulan' ? 'Bulan Ini' : 'Semua Waktu'">Minggu Ini</span>
                                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div x-show="open" x-cloak x-transition.origin.top.right role="listbox"
                                    class="absolute right-0 top-full z-20 mt-1 min-w-[9.5rem] overflow-hidden rounded-lg border border-ink-200 bg-white py-1 shadow-lg">
                                    <button type="button" role="option" @click="period = 'minggu'; open = false"
                                        :class="period === 'minggu' ? 'bg-accent-50 text-accent-700' : 'text-slate-700 hover:bg-slate-100'"
                                        class="block w-full px-3 py-1.5 text-left text-xs font-medium transition-colors">Minggu Ini</button>
                                    <button type="button" role="option" @click="period = 'bulan'; open = false"
                                        :class="period === 'bulan' ? 'bg-accent-50 text-accent-700' : 'text-slate-700 hover:bg-slate-100'"
                                        class="block w-full px-3 py-1.5 text-left text-xs font-medium transition-colors">Bulan Ini</button>
                                    <button type="button" role="option" @click="period = 'semua'; open = false"
                                        :class="period === 'semua' ? 'bg-accent-50 text-accent-700' : 'text-slate-700 hover:bg-slate-100'"
                                        class="block w-full px-3 py-1.5 text-left text-xs font-medium transition-colors">Semua Waktu</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endisset
            </div>
        @endif

        @if ($user->isOwner())
            <div class="space-y-3">
                <h2 class="text-sm sm:text-base font-semibold text-slate-800">Stok Barang</h2>
                <x-stock-summary-cards :summary="$stockSummary" />
            </div>
        @endif

        @if ($user->isOwner())
            @php
                Illuminate\Support\Carbon::setLocale('id');

                $dailyTotals = \Illuminate\Support\Facades\DB::table('transactions')
                    ->whereDate('created_at', '>=', now()->subDays(6)->startOfDay())
                    ->selectRaw('DATE(created_at) as day, COALESCE(SUM(total_price),0) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day');
                $weekDays = [];
                for ($i = 6; $i >= 0; $i--) {
                    $d = now()->subDays($i)->copy();
                    $weekDays[] = [
                        'label' => $d->translatedFormat('l'),
                        'total' => (float) ($dailyTotals[$d->toDateString()] ?? 0),
                    ];
                }
                $weekMax = (float) collect($weekDays)->max('total') ?: 1;
            @endphp

            <x-card title="Penjualan 7 Hari Terakhir" subtitle="Ringkasan pendapatan harian">
                <x-slot:actions>
                    <span class="inline-flex items-center rounded-full bg-accent-100 px-3 py-1 text-xs font-semibold tabular-nums text-accent-700">
                        Total Minggu Ini: Rp {{ number_format($pendapatanMingguIni, 0, ',', '.') }}
                    </span>
                </x-slot:actions>
                <div class="flex h-44 items-end justify-between gap-2 sm:gap-3">
                    @foreach ($weekDays as $day)
                        <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                            <p class="max-w-full truncate text-[10px] font-medium tabular-nums text-slate-500">
                                Rp {{ number_format($day['total'], 0, ',', '.') }}
                            </p>
                            <div class="w-full max-w-[46px] rounded-t-lg transition-colors duration-200"
                                style="height: {{ max(4, round($day['total'] / $weekMax * 100)) }}%; background-color: {{ $day['total'] > 0 ? 'var(--color-accent-600)' : 'var(--color-ink-200)' }};">
                            </div>
                            <p class="text-xs font-medium text-slate-500">{{ $day['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
                <div class="space-y-6 xl:col-span-2">
                    <x-card title="Stok Menipis" subtitle="Produk di bawah batas minimum" padding="false">
                        @forelse ($lowStockProducts as $product)
                            <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3.5 transition-colors duration-200 hover:bg-ink-50/70 last:border-0">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-ink-900">{{ $product->name }}</p>
                                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed tabular-nums">
                                        Stok {{ number_format($product->stock, 0, ',', '.') }} · Minimum {{ number_format($product->minimum_stock, 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <x-badge :variant="$product->stock === 0 ? 'danger' : 'warning'" :dot="true">
                                        {{ $product->stock === 0 ? 'Habis' : 'Menipis' }}
                                    </x-badge>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-8">
                                <x-empty-state icon="package-check" title="Semua stok aman" message="Tidak ada produk yang menipis saat ini." />
                            </div>
                        @endforelse
                        <div class="border-t border-ink-100 px-5 py-3">
                            <x-button :href="route('stocks.index')" variant="outline" size="sm" icon="arrow-right">Lihat semua stok</x-button>
                        </div>
                    </x-card>
                </div>

                <div class="space-y-6 xl:col-span-3">
                    <x-card title="Transaksi Terbaru" subtitle="Daftar transaksi terakhir" padding="false">
                        <div class="table-wrap -m-0 rounded-none border-0 shadow-none">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Kasir</th>
                                        <th>Jenis</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentTransactions as $transaction)
                                        <tr class="transition-colors duration-200 hover:bg-ink-50/70">
                                            <td class="font-medium text-ink-900">{{ $transaction->invoice_number }}</td>
                                            <td>{{ $transaction->user->name }}</td>
                                            <td>{{ $transaction->delivery_type->value === 'dikirim' ? 'Dikirim' : 'Diambil' }}</td>
                                            <td class="text-right font-semibold text-ink-900">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <x-empty-state icon="shopping-bag" title="Belum ada transaksi" message="Transaksi pertama akan muncul di sini." />
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-card>

                    <x-card title="Mutasi Stok Terbaru" subtitle="Ringkasan aktivitas keluar-masuk barang" padding="false">
                        <div class="table-wrap -m-0 rounded-none border-0 shadow-none">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Produk</th>
                                        <th>Pengguna</th>
                                        <th>Waktu</th>
                                        <th class="text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentMovements as $movement)
                                        <tr class="transition-colors duration-200 hover:bg-ink-50/70">
                                            <td class="font-medium text-ink-900">{{ $movement->product?->name }}</td>
                                            <td>{{ $movement->user?->name }}</td>
                                            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                            <td class="text-right">
                                                <x-badge :variant="$movement->type->badgeVariant()" :dot="true">
                                                    {{ $movement->type->isIncoming() ? '+' : '−' }}{{ $movement->quantity }} {{ $movement->type->label() }}
                                                </x-badge>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <x-empty-state icon="arrow-down-up" title="Belum ada mutasi" message="Aktivitas stok akan tampil di sini." />
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-card>
                </div>
            </div>
        @endif

        @if ($user->isKasir())
            <x-card title="Transaksi Anda Terbaru" padding="false">
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Invoice</th>
                                <th>Waktu</th>
                                <th>Jenis</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentTransactions as $transaction)
                                <tr>
                                    <td class="font-medium text-ink-900">{{ $transaction->invoice_number }}</td>
                                    <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $transaction->delivery_type->value === 'dikirim' ? 'Dikirim' : 'Diambil' }}</td>
                                    <td class="font-semibold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</td>
                                    <td>
                                        <a href="{{ route('transactions.show', $transaction) }}"
                                            class="btn btn-sm btn-ghost">
                                            <i data-lucide="eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8">
                                        <x-empty-state icon="shopping-bag" title="Belum ada transaksi"
                                            message="Mulai buat transaksi baru lewat kasir." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-4">
                    <x-button :href="route('transactions.create')" variant="accent" icon="plus">
                        Buat Transaksi Baru
                    </x-button>
                </div>
            </x-card>
        @endif

        @if ($user->isPramuniaga())
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card title="Stok Menipis" subtitle="Perlu segera di restock" padding="false">
                    @forelse ($lowStockProducts as $product)
                        <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3.5 hover:bg-ink-50/70 last:border-0">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink-900">{{ $product->name }}</p>
                                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed tabular-nums">
                                    Stok {{ number_format($product->stock, 0, ',', '.') }} · Minimum {{ number_format($product->minimum_stock, 0, ',', '.') }}
                                </p>
                            </div>
                            <x-badge :variant="$product->stock === 0 ? 'danger' : 'warning'" :dot="true">
                                {{ $product->stock === 0 ? 'Habis' : 'Menipis' }}
                            </x-badge>
                        </div>
                    @empty
                        <div class="px-5 py-8">
                            <x-empty-state icon="package-check" title="Semua stok aman" message="Tidak ada produk yang menipis." />
                        </div>
                    @endforelse
                    <div class="flex flex-wrap items-center gap-2 border-t border-ink-100 bg-ink-50/40 px-5 py-3">
                        <x-button :href="route('stock-ins.create')" variant="accent" size="sm" icon="package-plus">
                            Catat Barang Masuk
                        </x-button>
                        <x-button :href="route('damaged-items.create')" variant="outline" size="sm" icon="alert-triangle">
                            Catat Barang Rusak / Hilang
                        </x-button>
                    </div>
                </x-card>

                <x-card title="Mutasi Stok Terbaru" padding="false">
                    @forelse ($recentMovements as $movement)
                        <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3.5 hover:bg-ink-50/70 last:border-0">
                            <div>
                                <p class="text-sm font-medium text-ink-900">{{ $movement->product?->name }}</p>
                                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $movement->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-badge :variant="$movement->type->badgeVariant()" :dot="true">
                                {{ $movement->type->isIncoming() ? '+' : '−' }}{{ $movement->quantity }} {{ $movement->type->label() }}
                            </x-badge>
                        </div>
                    @empty
                        <div class="px-5 py-8">
                            <x-empty-state icon="arrow-down-up" title="Belum ada mutasi" message="Aktivitas stok akan tampil di sini." />
                        </div>
                    @endforelse
                    <div class="border-t border-ink-100 bg-ink-50/40 px-5 py-3">
                        <x-button :href="route('stock-movements.index')" variant="outline" size="sm" icon="arrow-right">
                            Lihat Semua
                        </x-button>
                    </div>
                </x-card>
            </div>
        @endif
    </div>
@endsection