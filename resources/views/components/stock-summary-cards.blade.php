@props(['summary'])

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <a href="{{ route('stocks.index') }}" class="card p-5 transition-shadow hover:shadow-card">
        <div class="flex items-center gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-success-50 text-[18px] text-success-600">
                <i data-lucide="package-check"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Barang Tersedia</p>
                <p class="kpi-value">{{ number_format($summary['available'], 0, ',', '.') }}</p>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">dari {{ number_format($summary['product_count'], 0, ',', '.') }} produk</p>
            </div>
        </div>
    </a>
    <a href="{{ route('damaged-items.index', ['type' => 'rusak']) }}" class="card p-5 transition-shadow hover:shadow-card">
        <div class="flex items-center gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-danger-50 text-[18px] text-danger-600">
                <i data-lucide="alert-triangle"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Barang Rusak</p>
                <p class="kpi-value text-danger-600">{{ number_format($summary['damaged'], 0, ',', '.') }}</p>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    dari total mutasi Rusak · {{ number_format((float) $summary['percentage_damaged'], 1, ',', '.') }}% dari seluruh barang
                </p>
            </div>
        </div>
    </a>
    <a href="{{ route('stocks.index', ['filter' => 'menipis']) }}" class="card p-5 transition-shadow hover:shadow-card">
        <div class="flex items-center gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-warning-50 text-[18px] text-warning-700">
                <i data-lucide="trending-down"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Stok Menipis</p>
                <p class="kpi-value text-warning-700">{{ number_format($summary['low_stock_count'], 0, ',', '.') }}</p>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">produk perlu segera diisi</p>
            </div>
        </div>
    </a>
</div>
