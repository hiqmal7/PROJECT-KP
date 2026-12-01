@extends('layouts.app')

@section('title', 'Catat Barang Masuk')

@section('content')
    @php
        $supplierOptions = $suppliers->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()->all();
        $productOptions = $products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->price,
            'stock' => (int) $p->stock,
            'supplierId' => $p->supplier_id,
        ])->values()->all();
    @endphp

    <script>
        window.stockInForm = function () {
            return {
                supplierOpen: false,
                productOpen: false,
                supplierId: @js((string) old('supplier_id', '')),
                productId: '',
                productSearch: '',
                suppliers: @js($supplierOptions),
                products: @js($productOptions),

                get supplier() {
                    return this.suppliers.find((s) => String(s.id) === String(this.supplierId)) || null;
                },
                get availableProducts() {
                    if (!this.supplierId) return [];
                    return this.products.filter((p) => String(p.supplierId) === String(this.supplierId));
                },
                get filteredProducts() {
                    const query = this.productSearch.trim().toLowerCase();
                    const list = this.availableProducts;
                    if (!query) return list;
                    return list.filter((p) => p.name.toLowerCase().includes(query));
                },
                get selectedProduct() {
                    return this.products.find((p) => String(p.id) === String(this.productId)) || null;
                },
                get productPlaceholder() {
                    if (!this.supplierId) return '-- Pilih Supplier Dahulu --';
                    return this.availableProducts.length ? '-- Pilih Produk --' : '-- Tidak ada produk --';
                },
                fmt(n) {
                    return 'Rp ' + Math.round(Number(n)).toLocaleString('id-ID');
                },
                selectSupplier(supplier) {
                    this.supplierId = supplier ? String(supplier.id) : '';
                    this.productId = '';
                    this.productSearch = '';
                    this.supplierOpen = false;
                    this.syncProduct();
                    this.syncSupplier();
                },
                selectProduct(product) {
                    this.productId = String(product.id);
                    this.productSearch = '';
                    this.productOpen = false;
                    this.syncProduct();
                },
                clearProduct() {
                    if (!this.productId) return;
                    this.productId = '';
                    this.productSearch = '';
                    this.syncProduct();
                },
                syncSupplier() {
                    const el = this.$refs.supplierInput;
                    el.value = this.supplierId;
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                },
                syncProduct() {
                    const el = this.$refs.productInput;
                    el.value = this.productId;
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                },
            };
        };
    </script>

    <x-page-header title="Catat Barang Masuk" subtitle="Tambahkan stok produk dari supplier.">
        <x-slot:actions>
            <x-button :href="route('stock-ins.index')" variant="outline">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('stock-ins.store') }}" class="space-y-6"
        x-data="stockInForm()"
        @keydown.escape.window="supplierOpen = false; productOpen = false">
        @csrf

        {{-- Marker tersembut: dipakai test pemetaan supplier → produk --}}
        <div class="hidden" aria-hidden="true">
            @foreach ($products as $product)
                <span data-supplier="{{ $product->supplier_id }}" data-price="{{ $product->price }}"></span>
            @endforeach
        </div>

        <x-card title="Informasi Pengiriman">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="relative" @click.outside="supplierOpen = false">
                    <label for="supplier-trigger" class="label">Supplier</label>
                    <input type="hidden" name="supplier_id" id="supplier_id"
                        x-ref="supplierInput" value="{{ old('supplier_id') }}" :value="supplierId">

                    <button type="button" id="supplier-trigger"
                        class="input flex items-center justify-between gap-2 text-left focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        @click="supplierOpen = !supplierOpen" aria-haspopup="listbox" :aria-expanded="supplierOpen"
                        aria-label="Pilih supplier">
                        <span class="truncate" :class="supplier ? 'text-ink-900' : 'text-ink-400'"
                            x-text="supplier ? supplier.name : '-- Pilih Supplier --'">-- Pilih Supplier --</span>
                        <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-ink-400"></i>
                    </button>

                    <div x-show="supplierOpen" x-cloak x-transition.origin.top
                        class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-pop">
                        <ul class="max-h-56 overflow-y-auto p-1.5" role="listbox" aria-label="Daftar supplier">
                            <li role="option" :aria-selected="!supplierId">
                                <button type="button" @click="selectSupplier(null)"
                                    class="flex min-h-10 w-full items-center rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                    :class="!supplierId ? 'bg-orange-50 font-semibold text-orange-700' : 'text-ink-700 hover:bg-ink-100'">
                                    -- Pilih Supplier --
                                </button>
                            </li>
                            <template x-for="s in suppliers" :key="s.id">
                                <li role="option" :aria-selected="String(s.id) === String(supplierId)">
                                    <button type="button" @click="selectSupplier(s)"
                                        class="flex min-h-10 w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                        :class="String(s.id) === String(supplierId)
                                            ? 'bg-orange-50 font-semibold text-orange-700'
                                            : 'text-ink-800 hover:bg-ink-100'">
                                        <span class="truncate" x-text="s.name"></span>
                                        <svg x-show="String(s.id) === String(supplierId)" x-cloak
                                            class="h-4 w-4 shrink-0 text-orange-600" viewBox="0 0 20 20" fill="currentColor"
                                            aria-hidden="true">
                                            <path fill-rule="evenodd"
                                                d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>

                    @error('supplier_id')
                        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">Daftar produk akan menyesuaikan supplier yang dipilih.</p>
                </div>
            </div>
        </x-card>

        <x-card title="Daftar Barang">
            <div id="stockin-notices"></div>

            @if ($errors->has('items') || $errors->has('items.*'))
                <div class="mb-4 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->get('items') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                        @foreach ($errors->get('items.*') as $messages)
                            @foreach ($messages as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-5">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <div class="relative min-w-[220px] flex-1" @click.outside="productOpen = false">
                        <label for="product-trigger" class="label">Produk</label>
                        <input type="hidden" id="product-select" x-ref="productInput" :value="productId">

                        <button type="button" id="product-trigger" :disabled="!supplierId"
                            class="input flex h-auto min-h-[52px] items-center justify-between gap-2 py-2 text-left focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            @click="if (supplierId) { productOpen = !productOpen; if (productOpen) $nextTick(() => $refs.productSearch && $refs.productSearch.focus()); }"
                            aria-haspopup="listbox" :aria-expanded="productOpen" aria-label="Pilih produk">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate"
                                    :class="selectedProduct ? 'text-ink-900' : 'text-ink-400'"
                                    x-text="selectedProduct ? selectedProduct.name : productPlaceholder">-- Pilih Supplier Dahulu --</span>
                                <span class="block truncate text-xs sm:text-sm text-slate-500 leading-relaxed"
                                    x-show="selectedProduct" x-cloak
                                    x-text="selectedProduct ? 'Stok ' + selectedProduct.stock + ' · ' + fmt(selectedProduct.price) : ''"></span>
                            </span>
                            <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-ink-400"></i>
                        </button>

                    <div x-show="productOpen" x-cloak x-transition.origin.top
                        class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-pop">
                        <div class="border-b border-slate-200 p-2">
                            <label for="product-search" class="sr-only">Cari produk</label>
                            <input type="text" id="product-search" x-ref="productSearch" x-model="productSearch"
                                class="input focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                placeholder="Cari produk..." autocomplete="off"
                                @keydown.enter.prevent="if (filteredProducts.length === 1) selectProduct(filteredProducts[0])">
                        </div>
                        <ul class="max-h-64 overflow-y-auto p-1.5" role="listbox" aria-label="Daftar produk">
                            <template x-for="p in filteredProducts" :key="p.id">
                                <li role="option" :aria-selected="String(p.id) === String(productId)">
                                    <button type="button" @click="selectProduct(p)"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left transition-colors"
                                        :class="String(p.id) === String(productId)
                                            ? 'bg-orange-50 font-semibold text-orange-700'
                                            : 'text-ink-800 hover:bg-ink-100'">
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm" x-text="p.name"></span>
                                            <span class="block truncate text-xs font-normal text-slate-500"
                                                x-text="'Stok ' + p.stock + ' · Jual ' + fmt(p.price)"></span>
                                        </span>
                                        <svg x-show="String(p.id) === String(productId)" x-cloak
                                            class="h-4 w-4 shrink-0 text-orange-600" viewBox="0 0 20 20" fill="currentColor"
                                            aria-hidden="true">
                                            <path fill-rule="evenodd"
                                                d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </li>
                            </template>
                            <li x-show="supplierId && availableProducts.length === 0" x-cloak
                                class="px-3 py-4 text-xs sm:text-sm text-slate-500 leading-relaxed">
                                Tidak ada produk untuk supplier ini.
                            </li>
                            <li x-show="supplierId && availableProducts.length > 0 && filteredProducts.length === 0" x-cloak
                                class="px-3 py-4 text-xs sm:text-sm text-slate-500 leading-relaxed">
                                Produk tidak ditemukan.
                            </li>
                        </ul>
                    </div>
                    </div>
                    <div class="w-28">
                        <label for="qty-input" class="label">Jumlah</label>
                        <input type="number" id="qty-input" value="1" min="1" class="input h-[52px]">
                    </div>
                    <div class="w-36">
                        <label for="price-input" class="label">Harga Beli (Rp)</label>
                        <input type="number" id="price-input" min="0" class="input h-[52px]" placeholder="Harga beli">
                    </div>
                    <x-button type="button" id="add-item" icon="plus" class="h-[52px]">Tambah</x-button>
                </div>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">Hanya produk dari supplier terpilih yang ditampilkan.</p>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Harga Beli (Rp)</th>
                            <th class="text-right">Subtotal (Rp)</th>
                            <th class="text-right"></th>
                        </tr>
                    </thead>
                    <tbody id="cart-body">
                        <tr id="cart-empty">
                            <td colspan="5">
                                <x-empty-state icon="package-plus" title="Belum ada item"
                                    message="Pilih produk dan tekan tombol Tambah." />
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="cart-total-row" class="hidden">
                        <tr>
                            <td colspan="3" class="text-right font-semibold">Total</td>
                            <td id="grand-total" class="text-right font-bold tabular-nums">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        <div class="flex items-center gap-2">
            <x-button type="submit" variant="accent" size="lg" icon="package-check">Simpan Barang Masuk</x-button>
            <x-button :href="route('stock-ins.index')" variant="outline">Batal</x-button>
        </div>
    </form>

    <script>
        @php
            $productMap = $products->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'stock' => (int) $p->stock,
                    'supplierId' => $p->supplier_id,
                ];
            })->keyBy('id')->all();
        @endphp
        const products = {!! json_encode($productMap) !!};

        const oldItems = @json(old('items', []));
        let index = 0;

        const cartBody = document.getElementById('cart-body');
        const cartEmpty = document.getElementById('cart-empty');
        const cartTotalRow = document.getElementById('cart-total-row');
        const grandTotal = document.getElementById('grand-total');
        const noticeBox = document.getElementById('stockin-notices');
        const supplierSelect = document.getElementById('supplier_id');
        const productSelect = document.getElementById('product-select');
        const qtyInput = document.getElementById('qty-input');
        const priceInput = document.getElementById('price-input');
        const addItemButton = document.getElementById('add-item');

        function fmt(n) {
            return 'Rp ' + Math.round(n).toLocaleString('id-ID');
        }

        function pushNotice(message) {
            const el = noticeBox.appendChild(document.createElement('div'));
            el.className = 'mb-3 flex items-center gap-2.5 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700';
            el.innerHTML = '<i data-lucide="circle-alert"></i>' + message;
            if (window.LucideIcons) window.LucideIcons.initIcons();
            setTimeout(() => el.remove(), 4000);
        }

        function isProductFromSupplier(product, supplierId) {
            return Boolean(product && supplierId && String(product.supplierId) === String(supplierId));
        }

        function removeInvalidRows(supplierId) {
            let removed = 0;

            cartBody.querySelectorAll('tr[data-row]').forEach(row => {
                if (!isProductFromSupplier(products[row.dataset.productId], supplierId)) {
                    row.remove();
                    removed++;
                }
            });

            if (removed === 0) {
                return;
            }

            if (!cartBody.querySelectorAll('tr[data-row]').length) {
                cartEmpty.style.display = '';
            }

            recalc();
            pushNotice(`${removed} item dihapus karena tidak sesuai dengan supplier yang dipilih.`);
        }

        function filterProductOptions(initial = false) {
            const supplierId = supplierSelect.value;

            addItemButton.disabled = !supplierId;

            if (!productSelect.value) {
                priceInput.value = '';
            }

            if (!initial) {
                removeInvalidRows(supplierId);
            }
        }

        function recalc() {
            let total = 0;
            cartBody.querySelectorAll('tr[data-row]').forEach(row => {
                const qty = parseInt(row.querySelector('.row-qty').value, 10) || 0;
                const price = parseFloat(row.querySelector('.row-price').value) || 0;
                const sub = qty * price;
                total += sub;
                row.querySelector('.row-subtotal').textContent = fmt(sub);
            });
            grandTotal.textContent = fmt(total);
            cartTotalRow.classList.toggle('hidden', total === 0);
        }

        function appendRow(productId, qty, price) {
            const product = products[productId];
            const q = parseInt(qty, 10) || 0;
            const p = parseFloat(price);

            if (!product || q < 1 || p < 0) return false;

            cartEmpty.style.display = 'none';

            const row = document.createElement('tr');
            row.dataset.row = '1';
            row.dataset.productId = String(product.id);
            row.innerHTML = `
                <td class="font-medium text-ink-900">${product.name}
                    <input type="hidden" name="items[${index}][product_id]" value="${product.id}">
                </td>
                <td>
                    <input type="number" name="items[${index}][quantity]" value="${q}" min="1"
                        class="row-qty input w-20 px-2 text-center">
                </td>
                <td>
                    <input type="number" name="items[${index}][price]" value="${p}" min="0"
                        class="row-price input w-32 px-2">
                </td>
                <td class="row-subtotal text-right font-semibold">${fmt(p * q)}</td>
                <td class="text-right">
                    <button type="button" class="row-remove rounded p-1 text-ink-400 hover:text-danger-600" aria-label="Hapus">
                        <i data-lucide="trash-2"></i>
                    </button>
                </td>
            `;

            row.querySelector('.row-remove').addEventListener('click', () => {
                row.remove();
                if (!cartBody.querySelectorAll('tr[data-row]').length) {
                    cartEmpty.style.display = '';
                }
                recalc();
            });
            row.querySelector('.row-qty').addEventListener('input', recalc);
            row.querySelector('.row-price').addEventListener('input', recalc);

            cartBody.appendChild(row);
            index++;
            recalc();

            return true;
        }

        supplierSelect.addEventListener('change', () => filterProductOptions());

        productSelect.addEventListener('change', () => {
            if (productSelect.value && products[productSelect.value]) {
                priceInput.value = products[productSelect.value].price;
            } else {
                priceInput.value = '';
            }
        });

        addItemButton.addEventListener('click', () => {
            const supplierId = supplierSelect.value;

            if (!supplierId) {
                pushNotice('Pilih supplier terlebih dahulu.');
                return;
            }

            if (!productSelect.value) {
                pushNotice('Pilih produk terlebih dahulu.');
                return;
            }

            if (!isProductFromSupplier(products[productSelect.value], supplierId)) {
                pushNotice('Produk yang dipilih tidak valid untuk supplier ini.');
                return;
            }

            appendRow(
                parseInt(productSelect.value, 10),
                parseInt(qtyInput.value, 10),
                parseFloat(priceInput.value) || products[productSelect.value].price,
            );
        });

        filterProductOptions(true);

        if (oldItems.length) {
            let skipped = 0;

            oldItems.forEach(item => {
                const product = products[item.product_id];

                if (!isProductFromSupplier(product, supplierSelect.value)) {
                    skipped++;
                    return;
                }

                appendRow(
                    parseInt(item.product_id, 10),
                    parseInt(item.quantity, 10),
                    parseFloat(item.price),
                );
            });

            if (skipped > 0) {
                pushNotice(`${skipped} item lama tidak ditampilkan karena tidak sesuai dengan supplier yang dipilih.`);
            }
        }
    </script>
@endsection
