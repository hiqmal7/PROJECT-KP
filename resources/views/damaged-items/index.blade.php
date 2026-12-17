@extends('layouts.app')

@section('title', 'Barang Rusak / Hilang')

@section('content')
    @php
        $damageForm = [
            'open' => $errors->any() || request()->boolean('catat'),
            'type' => old('type', 'rusak'),
            'productId' => (string) old('product_id', ''),
            'quantity' => (int) old('quantity', 1),
            'notes' => old('notes', ''),
            'products' => $products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'stock' => (int) $product->stock,
                'unit' => $product->unit,
            ])->values()->all(),
        ];

        $pillQuery = collect(request()->query())
            ->filter(fn ($value) => is_scalar($value) && $value !== '')
            ->except(['type', 'jenis', 'page', 'catat'])
            ->all();
        $pillBase = 'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium tabular-nums transition-colors duration-150';
        $pillActive = 'bg-slate-900 text-white shadow-card';
        $pillIdle = 'bg-ink-100 text-ink-700 hover:bg-ink-200';

        $pills = [
            'all' => ['label' => 'Semua', 'value' => null],
            'rusak' => ['label' => 'Rusak', 'value' => 'rusak'],
            'hilang' => ['label' => 'Hilang', 'value' => 'hilang'],
        ];
    @endphp

    <div @if (auth()->user()->isPramuniaga())
        x-data="damagedItemForm()"
        @keydown.escape.window="productDropdownOpen ? (productDropdownOpen = false) : (open && closeModal())"
        x-effect="document.body.classList.toggle('overflow-hidden', open)"
    @endif>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Barang Rusak / Hilang</h1>
                <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Catatan barang rusak dan hilang beserta pengurangan stoknya.</p>
            </div>
            @if (auth()->user()->isPramuniaga())
                <x-button :href="route('damaged-items.create')" variant="primary" icon="plus" class="h-11">
                    Catat Barang Rusak / Hilang
                </x-button>
            @endif
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('damaged-items.index', ['type' => 'rusak']) }}" class="card p-5 transition-shadow hover:shadow-card">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-warning-50 text-[18px] text-warning-700">
                        <i data-lucide="alert-triangle"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Total Barang Rusak</p>
                        <p class="kpi-value text-warning-700">{{ number_format($stats['rusak'], 0, ',', '.') }}</p>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">unit tercatat</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('damaged-items.index', ['type' => 'hilang']) }}" class="card p-5 transition-shadow hover:shadow-card">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-danger-50 text-[18px] text-danger-600">
                        <i data-lucide="help-circle"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Total Barang Hilang</p>
                        <p class="kpi-value text-danger-600">{{ number_format($stats['hilang'], 0, ',', '.') }}</p>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">unit tercatat</p>
                    </div>
                </div>
            </a>

            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-info-50 text-[18px] text-info-600">
                        <i data-lucide="clipboard-list"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Total Catatan</p>
                        <p class="kpi-value">{{ number_format($stats['records'], 0, ',', '.') }}</p>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">laporan tersimpan</p>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-ink-100 text-[18px] text-ink-600">
                        <i data-lucide="package"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs sm:text-sm text-slate-500 leading-relaxed">Produk Terdampak</p>
                        <p class="kpi-value">{{ number_format($stats['products'], 0, ',', '.') }}</p>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">jenis produk</p>
                    </div>
                </div>
            </div>
        </div>

        <x-card class="mb-6">
            <form method="GET" action="{{ route('damaged-items.index') }}" class="flex flex-wrap items-end gap-3">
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
                    <x-button :href="route('damaged-items.index')" variant="outline" class="h-11">Reset</x-button>
                </div>
            </form>
        </x-card>

        <div class="mb-4 flex flex-wrap items-center gap-2">
            @foreach ($pills as $key => $pill)
                <a href="{{ route('damaged-items.index', $pill['value'] ? array_merge($pillQuery, ['type' => $pill['value']]) : $pillQuery) }}"
                    class="{{ $pillBase }} {{ $type === $pill['value'] ? $pillActive : $pillIdle }}">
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
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="text-right">Jumlah</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                        @if (auth()->user()->isOwner())
                            <th class="text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-center">{{ $items->firstItem() + $loop->index }}</td>
                            <td>
                                <p class="font-medium text-ink-900">{{ $item->created_at->format('d/m/Y') }}</p>
                                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $item->created_at->format('H:i') }}</p>
                            </td>
                            <td class="font-medium text-ink-900">{{ $item->product?->name }}</td>
                            <td>{{ $item->product?->category?->name ?? '—' }}</td>
                            <td class="text-right font-semibold {{ $item->type->badgeVariant() === 'danger' ? 'text-danger-700' : 'text-warning-700' }}">
                                {{ number_format($item->quantity, 0, ',', '.') }}
                                <span class="ml-1 text-xs font-normal text-slate-500">{{ $item->product?->unit }}</span>
                            </td>
                            <td>
                                <x-badge :variant="$item->type->badgeVariant()" :dot="true">
                                    {{ $item->type->label() }}
                                </x-badge>
                            </td>
                            <td class="max-w-[260px] text-ink-700">{{ $item->notes }}</td>
                            <td>{{ $item->user?->name }}</td>
                            @if (auth()->user()->isOwner())
                                <td class="text-right">
                                    <form method="POST" action="{{ route('damaged-items.destroy', $item) }}"
                                        data-confirm="Batalkan catatan ini dan kembalikan stok produk?">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="outline" size="icon" icon="trash-2"
                                            title="Batalkan catatan" aria-label="Batalkan catatan barang rusak/hilang" />
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isOwner() ? 9 : 8 }}">
                                @if ($search || $type || $dateFrom || $dateTo)
                                    <x-empty-state icon="alert-triangle" title="Data tidak ditemukan"
                                        message="Belum ada catatan barang rusak atau hilang yang cocok dengan filter ini." />
                                @else
                                    <x-empty-state icon="alert-triangle" title="Belum ada catatan"
                                        message="Belum ada catatan barang rusak atau hilang." />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->total() >= 10)
            <div class="mt-4">
                <x-pagination :paginator="$items" :show-info="false" />
            </div>
        @endif

        @if (auth()->user()->isPramuniaga())
            <div id="damaged-item-modal" class="modal-overlay" x-show="open" x-cloak x-transition.opacity
                role="dialog" aria-modal="true" aria-labelledby="damaged-item-modal-title"
                aria-describedby="damaged-item-modal-desc" @click.self="closeModal()">
                <div class="modal-panel max-w-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-ink-100 px-5 py-4">
                        <div>
                            <h2 id="damaged-item-modal-title" class="text-sm sm:text-base font-semibold text-slate-800">
                                Catat Barang Rusak / Hilang
                            </h2>
                            <p id="damaged-item-modal-desc" class="mt-0.5 text-xs sm:text-sm text-slate-500 leading-relaxed">
                                Stok berkurang otomatis dan tercatat di modul ini.
                            </p>
                        </div>
                        <button type="button" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-ink-400 transition-colors hover:bg-ink-100 hover:text-ink-700"
                            @click="closeModal()" aria-label="Tutup form catat barang rusak/hilang">
                            <i data-lucide="x"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('damaged-items.store') }}"
                        class="max-h-[70vh] space-y-5 overflow-y-auto p-5">
                        @csrf

                        <div class="relative" @click.outside="productDropdownOpen = false">
                            <label for="damaged-item-product" class="label" id="damaged-item-product-label">Produk</label>
                            <button type="button" id="damaged-item-product" x-ref="productTrigger"
                                class="input flex h-11 w-full items-center justify-between gap-3 text-left"
                                @click="toggleProductDropdown()" aria-haspopup="listbox"
                                :aria-expanded="productDropdownOpen">
                                <span class="truncate" x-text="selectedProduct
                                    ? selectedProduct.name + ' (stok ' + formatNumber(selectedProduct.stock) + ')'
                                    : 'Pilih produk'"
                                    :class="selectedProduct ? 'text-ink-900' : 'text-ink-400'"></span>
                                <i data-lucide="chevrons-up-down" class="shrink-0 text-ink-400"></i>
                            </button>
                            <input type="hidden" name="product_id" x-model="productId">

                            <div x-show="productDropdownOpen" x-cloak x-transition.opacity
                                class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-ink-200 bg-surface shadow-pop">
                                <div class="border-b border-ink-100 p-2">
                                    <label for="damaged-item-product-search" class="sr-only">Cari produk</label>
                                    <input type="text" id="damaged-item-product-search" x-ref="productSearch"
                                        x-model="productSearch" class="input h-11"
                                        placeholder="Cari produk..." @keydown.enter.prevent="selectFirstProduct()">
                                </div>
                                <ul class="max-h-60 overflow-y-auto p-1.5" role="listbox"
                                    aria-labelledby="damaged-item-product-label">
                                    <template x-for="product in filteredProducts" :key="product.id">
                                        <li role="option" :aria-selected="String(product.id) === String(productId)">
                                            <button type="button"
                                                class="flex min-h-11 w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                                :class="String(product.id) === String(productId)
                                                    ? 'bg-accent-50 font-semibold text-accent-800'
                                                    : (product.stock === 0
                                                        ? 'cursor-not-allowed text-ink-400'
                                                        : 'text-ink-800 hover:bg-ink-100')"
                                                :disabled="product.stock === 0"
                                                @click="selectProduct(product)">
                                                <span class="truncate" x-text="product.name"></span>
                                                <span class="shrink-0 text-xs"
                                                    x-text="product.stock === 0 ? 'Stok habis' : 'Stok ' + formatNumber(product.stock)"></span>
                                            </button>
                                        </li>
                                    </template>
                                    <li x-show="filteredProducts.length === 0" class="px-3 py-4 text-xs sm:text-sm text-slate-500 leading-relaxed">
                                        Produk tidak ditemukan.
                                    </li>
                                </ul>
                            </div>

                            @error('product_id')
                                <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset>
                            <legend class="label">Jenis</legend>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label
                                    class="flex min-h-[64px] cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors"
                                    :class="type === 'rusak' ? 'border-warning-500 bg-warning-50' : 'border-ink-200 hover:bg-ink-50'">
                                    <input type="radio" name="type" value="rusak" x-model="type"
                                        class="mt-1 h-4 w-4 accent-warning-600">
                                    <span>
                                        <span class="block text-sm font-semibold text-ink-900">Rusak</span>
                                        <span class="block text-xs leading-relaxed text-slate-500">Barang ada, tapi tidak layak jual</span>
                                    </span>
                                </label>
                                <label
                                    class="flex min-h-[64px] cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors"
                                    :class="type === 'hilang' ? 'border-danger-500 bg-danger-50' : 'border-ink-200 hover:bg-ink-50'">
                                    <input type="radio" name="type" value="hilang" x-model="type"
                                        class="mt-1 h-4 w-4 accent-danger-600">
                                    <span>
                                        <span class="block text-sm font-semibold text-ink-900">Hilang</span>
                                        <span class="block text-xs leading-relaxed text-slate-500">Barang tidak ditemukan</span>
                                    </span>
                                </label>
                            </div>
                            @error('type')
                                <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div>
                            <label for="damaged-item-quantity" class="label">Jumlah</label>
                            <div class="flex max-w-[220px] items-center gap-2">
                                <button type="button"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-ink-300 bg-surface text-ink-700 transition-colors hover:bg-ink-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    @click="quantity = Math.max(1, quantity - 1)" :disabled="quantity <= 1"
                                    aria-label="Kurangi jumlah">
                                    <i data-lucide="minus"></i>
                                </button>
                                <input type="number" name="quantity" id="damaged-item-quantity" x-model.number="quantity"
                                    min="1" :max="maxStock" class="input h-11 text-center" required>
                                <button type="button"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-ink-300 bg-surface text-ink-700 transition-colors hover:bg-ink-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    @click="quantity = Math.min(maxStock, quantity + 1)"
                                    :disabled="!selectedProduct || quantity >= maxStock" aria-label="Tambah jumlah">
                                    <i data-lucide="plus"></i>
                                </button>
                            </div>
                            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed"
                                x-text="selectedProduct ? 'Maksimal ' + formatNumber(maxStock) + ' (sesuai stok saat ini)' : 'Pilih produk untuk melihat batas jumlah.'"></p>
                            @error('quantity')
                                <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="damaged-item-notes" class="label">Keterangan</label>
                            <textarea name="notes" id="damaged-item-notes" rows="3" maxlength="255" x-model="notes"
                                class="input" placeholder="Tuliskan alasan barang rusak atau hilang..." required></textarea>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="suggestion in suggestions" :key="suggestion">
                                    <button type="button" @click="notes = suggestion"
                                        class="inline-flex min-h-11 items-center rounded-full bg-ink-100 px-3.5 text-xs font-medium text-ink-700 transition-colors hover:bg-ink-200"
                                        x-text="suggestion"></button>
                                </template>
                            </div>
                            @error('notes')
                                <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="rounded-xl border border-ink-200 bg-ink-50 px-4 py-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pratinjau</p>
                            <p class="mt-1 text-sm text-ink-800" x-show="selectedProduct" x-cloak>
                                Stok <span class="font-semibold" x-text="selectedProduct?.name"></span>
                                <span class="font-semibold" x-text="formatNumber(selectedProduct?.stock)"></span>
                                →
                                <span class="font-semibold text-accent-700" x-text="formatNumber(previewAfter)"></span>
                            </p>
                            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed" x-show="!selectedProduct" x-cloak>
                                Pilih produk untuk melihat pratinjau stok.
                            </p>
                        </div>

                        <div class="flex flex-wrap justify-end gap-2 border-t border-ink-100 pt-4">
                            <button type="button" class="btn btn-outline h-11" @click="closeModal()">Batal</button>
                            <button type="submit" class="btn btn-primary h-11" :disabled="!canSubmit">
                                Simpan Catatan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script type="application/json" id="damaged-item-form-data">{!! json_encode($damageForm, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
            <script>
                window.damagedItemForm = function () {
                    const data = JSON.parse(document.getElementById('damaged-item-form-data').textContent);

                    return {
                        open: data.open,
                        type: data.type || 'rusak',
                        productId: data.productId || '',
                        quantity: Number(data.quantity) || 1,
                        notes: data.notes || '',
                        products: data.products || [],
                        productDropdownOpen: false,
                        productSearch: '',

                        get selectedProduct() {
                            return this.products.find((product) => String(product.id) === String(this.productId)) || null;
                        },
                        get filteredProducts() {
                            const keyword = this.productSearch.trim().toLowerCase();

                            if (keyword === '') {
                                return this.products;
                            }

                            return this.products.filter((product) => product.name.toLowerCase().includes(keyword));
                        },
                        get maxStock() {
                            return this.selectedProduct ? Number(this.selectedProduct.stock) : 0;
                        },
                        get previewAfter() {
                            if (!this.selectedProduct) {
                                return 0;
                            }

                            const quantity = Math.max(0, Number(this.quantity) || 0);

                            return Math.max(0, this.maxStock - quantity);
                        },
                        get suggestions() {
                            return this.type === 'hilang'
                                ? ['Selisih saat stok opname', 'Tidak ditemukan di gudang', 'Terbawa pelanggan']
                                : ['Pecah / patah', 'Kemasan sobek', 'Basah / berkarat'];
                        },
                        get canSubmit() {
                            return this.selectedProduct !== null
                                && Number.isInteger(this.quantity)
                                && this.quantity >= 1
                                && this.quantity <= this.maxStock
                                && this.notes.trim().length > 0;
                        },

                        init() {
                            this.$watch('productId', () => this.clampQuantity());
                            this.clampQuantity();

                            if (this.open) {
                                this.$nextTick(() => this.$refs.productTrigger?.focus());
                            }
                        },
                        formatNumber(value) {
                            return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
                        },
                        toggleProductDropdown() {
                            this.productDropdownOpen = !this.productDropdownOpen;

                            if (this.productDropdownOpen) {
                                this.$nextTick(() => this.$refs.productSearch?.focus());
                            }
                        },
                        selectProduct(product) {
                            if (product.stock <= 0) {
                                return;
                            }

                            this.productId = String(product.id);
                            this.productDropdownOpen = false;
                            this.productSearch = '';
                            this.$nextTick(() => this.$refs.productTrigger?.focus());
                        },
                        selectFirstProduct() {
                            const product = this.filteredProducts.find((item) => item.stock > 0);

                            if (product) {
                                this.selectProduct(product);
                            }
                        },
                        clampQuantity() {
                            if (!this.selectedProduct) {
                                this.quantity = 1;

                                return;
                            }

                            this.quantity = Math.min(Math.max(1, Number(this.quantity) || 1), this.maxStock);
                        },
                        openModal() {
                            this.open = true;
                            this.productDropdownOpen = false;
                            this.$nextTick(() => this.$refs.productTrigger?.focus());
                        },
                        closeModal() {
                            this.open = false;
                            this.productDropdownOpen = false;
                            this.productSearch = '';
                            this.$nextTick(() => this.$refs.productTrigger?.focus());
                        },
                    };
                };
            </script>
        @endif
    </div>
@endsection