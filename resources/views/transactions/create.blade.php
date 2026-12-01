@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
    @php
        $notesPlaceholders = [
            'cash' => 'Contoh: pembayaran tunai diterima langsung...',
            'transfer' => 'Contoh: transfer BCA a.n. Budi, ref 12345...',
            'bon' => 'Contoh: Bon Pak Haji Ujang (mandor), pelunasan tgl 15...',
        ];
        $selectedPaymentMethod = old('payment_method', 'cash');
    @endphp

    <form method="POST" action="{{ route('transactions.store') }}" id="pos-form">
        @csrf

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700" role="alert">
                <p class="flex items-center gap-2 font-semibold">
                    <i data-lucide="circle-alert"></i> Transaksi tidak dapat diproses
                </p>
                <ul class="mt-1.5 list-inside list-disc space-y-0.5 pl-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            {{-- ===================== KOLOM KIRI: KATALOG ===================== --}}
            <div class="min-w-0">
                {{-- Box pencarian & filter kategori --}}
                <div class="card px-4 py-3">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                            <i data-lucide="search" class="h-4 w-4"></i>
                        </span>
                        <input type="text" id="pos-search" placeholder="Cari produk... (tekan /)"
                            class="input h-9 border-ink-200 pl-9 pr-9" autocomplete="off" aria-label="Cari produk">
                        <button type="button" id="pos-search-clear" aria-label="Bersihkan pencarian"
                            class="absolute inset-y-0 right-1.5 hidden cursor-pointer items-center justify-center rounded p-1 text-ink-400 transition-colors hover:bg-ink-100 hover:text-ink-700">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>

                    <div class="mt-2.5 flex flex-wrap gap-1.5" id="pos-categories">
                        <button type="button" data-cat=""
                            class="cat-chip rounded-md px-2.5 py-1 text-xs font-medium transition-colors duration-150 bg-accent-600 text-white">
                            Semua
                        </button>
                        @foreach ($products->pluck('category')->filter()->unique('id') as $category)
                            <button type="button" data-cat="{{ $category->id }}"
                                class="cat-chip rounded-md px-2.5 py-1 text-xs font-medium transition-colors duration-150 bg-ink-100 text-ink-600 hover:bg-ink-200">
                                {{ $category->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Grid produk (card compact) --}}
                <div id="pos-grid" class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($products as $product)
                        @php
                            $stockClass = match (true) {
                                $product->stock === 0 => 'font-semibold text-red-600',
                                $product->isStockCritical() => 'font-semibold text-amber-600',
                                default => 'font-medium text-slate-500',
                            };
                        @endphp
                        <button type="button" data-add-product="{{ $product->id }}" data-stock="{{ $product->stock }}"
                            class="product-card relative flex h-full flex-col justify-between rounded-xl border border-ink-200 bg-surface p-4 text-left transition-all duration-150 hover:shadow-card-hover disabled:cursor-not-allowed disabled:opacity-60">
                            <div class="flex items-start justify-between gap-2">
                                <p class="min-h-[2.5rem] line-clamp-2 flex-1 text-sm font-semibold leading-snug text-ink-900">{{ $product->name }}</p>
                                <span class="pos-in-cart shrink-0 items-center rounded-full bg-orange-500 px-2 py-0.5 text-[11px] font-bold leading-5 text-white"
                                    aria-hidden="true">
                                    ×<span class="pos-incart-qty">0</span>
                                </span>
                            </div>

                            <p class="mt-1 truncate text-xs text-ink-400">
                                {{ $product->category?->name }}
                                <span class="text-ink-300">·</span>
                                {{ $product->unit }}
                            </p>

                            <div class="mt-auto flex items-end justify-between gap-2 pt-3">
                                <p class="text-base font-bold tabular-nums text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                                <p class="shrink-0 whitespace-nowrap text-xs {{ $stockClass }}">
                                    Stok <span class="pos-stock font-medium">{{ $product->stock }}</span>
                                </p>
                            </div>

                            <span class="pos-full-overlay pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-xl bg-white/85 px-3 text-center" aria-hidden="true">
                                <span class="text-xs font-semibold text-warning-700">Stok di keranjang penuh</span>
                            </span>
                        </button>
                    @empty
                        <div class="col-span-full">
                            <x-empty-state icon="package" title="Tidak ada produk aktif"
                                message="Belum ada produk yang bisa dijual." />
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ===================== KOLOM KANAN: KERANJANG & BAYAR ===================== --}}
            <div class="min-w-0 lg:sticky lg:top-[88px]">
                <div class="card flex flex-col lg:max-h-[calc(100vh-7rem)] lg:overflow-hidden">
                    {{-- Header keranjang --}}
                    <div class="flex shrink-0 items-center justify-between gap-3 border-b border-ink-100 px-4 py-3 sm:px-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-accent-100 text-[15px] text-accent-700">
                                <i data-lucide="shopping-cart"></i>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-ink-900">Keranjang</p>
                                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed" id="cart-count">0 item</p>
                            </div>
                        </div>
                        <button type="button" id="cart-clear"
                            class="btn btn-sm btn-ghost text-danger-600 hover:bg-danger-50">
                            <i data-lucide="trash-2"></i>
                            <span>Hapus Semua</span>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                        {{-- Daftar item --}}
                        <div class="min-h-[120px] px-4 py-3 sm:px-5" id="cart-list">
                            <div id="cart-empty-state" class="flex flex-col items-center px-4 py-6 text-center">
                                <span class="mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-ink-100 text-[22px] text-ink-300">
                                    <i data-lucide="shopping-basket"></i>
                                </span>
                                <p class="text-sm font-medium text-ink-600">Keranjang kosong</p>
                                <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Klik produk di kiri untuk menambah.</p>
                            </div>
                        </div>

                        {{-- Pembayaran --}}
                        <div class="border-t border-ink-100 px-4 py-3 sm:px-5">
                        <div id="pos-notices"></div>

                        {{-- Metode Pembayaran --}}
                        <div class="space-y-1.5">
                            <p class="text-sm font-semibold text-ink-800">Metode Pembayaran</p>
                            <div class="grid grid-cols-2 gap-2">
                                @php
                                    $paymentMethods = [
                                        ['value' => 'cash', 'label' => 'Tunai', 'icon' => 'banknote'],
                                        ['value' => 'transfer', 'label' => 'Transfer', 'icon' => 'landmark'],
                                        ['value' => 'bon', 'label' => 'Bon/Kredit', 'icon' => 'clock'],
                                    ];
                                @endphp
                                @foreach ($paymentMethods as $method)
                                    <label
                                        class="flex cursor-pointer items-center gap-2 rounded-lg border border-ink-200 bg-surface px-2.5 py-2 text-sm text-ink-700 transition-colors hover:border-ink-300 has-[:checked]:border-accent-500 has-[:checked]:bg-accent-50 has-[:checked]:font-semibold has-[:checked]:text-accent-800">
                                        <input type="radio" name="payment_method" value="{{ $method['value'] }}"
                                            @checked(old('payment_method', 'cash') === $method['value'])
                                            class="h-4 w-4 text-accent-600 focus:ring-accent-500">
                                        <i data-lucide="{{ $method['icon'] }}" class="h-4 w-4 shrink-0 text-ink-400"></i>
                                        <span>{{ $method['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Panduan Bon/Kredit --}}
                        <div id="bon-notice"
                            class="mt-2.5 flex items-start gap-2 rounded-lg border border-warning-200 bg-warning-50 px-3 py-2 text-xs leading-relaxed text-warning-700 @if (old('payment_method', 'cash') !== 'bon') hidden @endif">
                            <i data-lucide="notebook-pen" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <span><strong class="font-semibold">Bon/Kredit:</strong> Transaksi dicatat sebagai bon/kredit. Cantumkan nama peminjam/pelanggan dan jadwal pelunasan di kolom Catatan.</span>
                        </div>

                        {{-- Pengingat keamanan transfer --}}
                        <div id="transfer-notice"
                            class="mt-2.5 flex items-start gap-2 rounded-lg border border-info-200 bg-info-50 px-3 py-2 text-xs leading-relaxed text-info-700 @if (old('payment_method', 'cash') !== 'transfer') hidden @endif">
                            <i data-lucide="shield-check" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <span>Pastikan dana sudah masuk di mutasi rekening toko sebelum menyerahkan/mengirim barang.</span>
                        </div>

                        <div class="mt-3 space-y-1.5 text-sm">
                            <p class="font-semibold text-ink-800">Jenis Transaksi</p>
                            <label class="flex cursor-pointer items-center gap-2.5 text-ink-700">
                                <input type="radio" name="delivery_type" value="diambil" data-delivery="0"
                                    @checked(old('delivery_type', 'diambil') === 'diambil')
                                    class="h-4 w-4 text-accent-600 focus:ring-accent-500">
                                <span><i data-lucide="store" class="mr-1 -mt-0.5 inline text-ink-400"></i>Diambil di toko</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2.5 text-ink-700">
                                <input type="radio" name="delivery_type" value="dikirim" data-delivery="1"
                                    @checked(old('delivery_type') === 'dikirim')
                                    class="h-4 w-4 text-accent-600 focus:ring-accent-500">
                                <span><i data-lucide="truck" class="mr-1 -mt-0.5 inline text-ink-400"></i>Dikirim</span>
                            </label>
                        </div>

                        <div id="pickup-status" class="mt-3 space-y-1.5 rounded-lg border border-ink-200 bg-surface p-2.5 text-sm @if (old('delivery_type') === 'dikirim') hidden @endif">
                            <p class="font-semibold text-ink-800">Validasi Pengambilan Barang</p>
                            <label class="flex cursor-pointer items-center gap-2.5 text-ink-700">
                                <input type="radio" name="picked_up" value="0"
                                    @checked(old('picked_up', '0') === '0')
                                    class="h-4 w-4 text-accent-600 focus:ring-accent-500">
                                <span>Barang <strong>belum</strong> diambil pelanggan</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2.5 text-ink-700">
                                <input type="radio" name="picked_up" value="1"
                                    @checked(old('picked_up') === '1')
                                    class="h-4 w-4 text-accent-600 focus:ring-accent-500">
                                <span>Barang <strong>sudah</strong> diambil pelanggan</span>
                            </label>
                        </div>

                        <div id="delivery-fields" class="mt-3 space-y-2 rounded-lg border border-ink-200 bg-surface p-2.5 @if (old('delivery_type') !== 'dikirim') hidden @endif">
                            <div>
                                <label for="recipient_name" class="label mb-1">Nama Penerima</label>
                                <input type="text" name="recipient_name" id="recipient_name"
                                    value="{{ old('recipient_name') }}" class="input" placeholder="Nama penerima">
                            </div>
                            <div>
                                <label for="delivery_address" class="label mb-1">Alamat Pengiriman</label>
                                <textarea name="delivery_address" id="delivery_address" rows="2" class="input"
                                    placeholder="Alamat lengkap">{{ old('delivery_address') }}</textarea>
                            </div>
                        </div>

                        {{-- Input pembayaran tunai --}}
                        <div id="cash-section" x-data="{ paidInvalid: @js($errors->has('paid_amount')) }"
                            class="mt-3 space-y-2 rounded-lg border border-ink-200 bg-surface p-2.5 @if (old('payment_method', 'cash') !== 'cash') hidden @endif">
                            <p class="font-semibold text-ink-800">Pembayaran Tunai</p>
                            <div>
                                <label for="paid-amount" class="label mb-1">Uang Dibayar</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-medium text-ink-400">Rp</span>
                                    <input type="number" name="paid_amount" id="paid-amount" min="0" step="any"
                                        value="{{ old('paid_amount') }}" inputmode="numeric" autocomplete="off"
                                        @input="paidInvalid = false"
                                        :class="paidInvalid ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : ''"
                                        class="input pl-9 text-right text-sm font-semibold" placeholder="0">
                                </div>
                                <p x-show="paidInvalid" x-cloak
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="mt-1 text-xs text-red-600">
                                    {{ $errors->first('paid_amount') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-1.5" id="quick-cash">
                                <button type="button" data-cash="pas" class="btn btn-sm btn-outline">Pas</button>
                                <button type="button" data-cash="10000" class="btn btn-sm btn-outline">10.000</button>
                                <button type="button" data-cash="20000" class="btn btn-sm btn-outline">20.000</button>
                                <button type="button" data-cash="50000" class="btn btn-sm btn-outline">50.000</button>
                                <button type="button" data-cash="100000" class="btn btn-sm btn-outline">100.000</button>
                                <button type="button" data-cash="0" class="btn btn-sm btn-outline" aria-label="Kosongkan nominal pembayaran">C</button>
                            </div>
                        </div>

                        {{-- Catatan opsional --}}
                        <div class="mt-3">
                            <label for="transaction-notes" class="label mb-1">
                                Catatan <span class="font-normal text-ink-400">(opsional)</span>
                            </label>
                            <textarea name="notes" id="transaction-notes" rows="2" maxlength="500"
                                class="input" placeholder="{{ $notesPlaceholders[$selectedPaymentMethod] ?? $notesPlaceholders['cash'] }}">{{ old('notes') }}</textarea>
                        </div>

                        </div>
                    </div>

                    {{-- Ringkasan & tombol --}}
                    <div class="shrink-0 border-t border-ink-100 bg-surface px-4 py-3 sm:px-5">
                        <div class="space-y-1 rounded-lg bg-ink-50 p-2.5 text-sm">
                            <div class="flex items-center justify-between text-ink-600">
                                <span>Subtotal</span>
                                <span id="sum-subtotal" class="font-medium tabular-nums text-ink-900">Rp 0</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-ink-200 pt-1 font-semibold text-ink-900">
                                <span>Total Bayar</span>
                                <span id="sum-total" class="tabular-nums">Rp 0</span>
                            </div>
                            <div id="row-paid" class="flex items-center justify-between text-ink-600 @if (old('payment_method', 'cash') !== 'cash') hidden @endif">
                                <span>Uang Dibayar</span>
                                <span id="sum-paid" class="font-medium tabular-nums text-ink-900">Rp 0</span>
                            </div>
                            <div id="row-change" class="flex items-center justify-between font-semibold text-success-600 @if (old('payment_method', 'cash') !== 'cash') hidden @endif">
                                <span>Uang Kembalian</span>
                                <span id="sum-change" class="tabular-nums">Rp 0</span>
                            </div>
                        </div>

                        <button type="submit" id="checkout-btn" disabled
                            class="btn btn-accent btn-lg mt-2.5 w-full shadow-card-hover disabled:cursor-not-allowed disabled:opacity-60 disabled:shadow-none">
                            <span id="checkout-btn-icon" class="inline-flex items-center gap-2">
                                <i data-lucide="check-circle"></i>
                                <span id="checkout-btn-label">Proses Pembayaran</span>
                                <span id="checkout-total" class="rounded-full bg-white/20 px-2.5 py-0.5 text-sm font-bold tabular-nums">Rp 0</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        @php
            $productMap = $products->map(function ($p) {
                return ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price, 'stock' => (int) $p->stock, 'unit' => $p->unit, 'category_id' => $p->category_id, 'category' => (string) $p->category?->name, 'safety' => (int) $p->safety_stock_limit];
            })->keyBy('id')->all();
        @endphp
        const products = {!! json_encode($productMap) !!};

        const productEls = new Map();
        document.querySelectorAll('[data-add-product]').forEach(el => {
            productEls.set(parseInt(el.dataset.addProduct, 10), el);
        });

        const oldItems = @json(old('items', []));
        const notesPlaceholders = @json($notesPlaceholders);
        let nextIndex = 0;
        const cartRows = new Map();

        function fmt(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        function total() {
            let t = 0;
            cartRows.forEach(row => t += (row.price || 0) * (row.qty || 0));
            return t;
        }

        function currentMethod() {
            const el = document.querySelector('input[name="payment_method"]:checked');
            return el ? el.value : 'cash';
        }

        function paidValue() {
            const el = document.getElementById('paid-amount');
            return el ? (parseFloat(el.value) || 0) : 0;
        }

        function updatePaymentUi() {
            const method = currentMethod();

            document.getElementById('bon-notice').classList.toggle('hidden', method !== 'bon');
            document.getElementById('transfer-notice').classList.toggle('hidden', method !== 'transfer');

            const notes = document.getElementById('transaction-notes');
            if (notes) notes.placeholder = notesPlaceholders[method] ?? notesPlaceholders.cash;
        }

        function updateTotal() {
            let count = 0;
            cartRows.forEach(row => count += row.qty);

            const t = total();
            const method = currentMethod();
            const isCash = method === 'cash';
            const paid = isCash ? paidValue() : 0;
            const change = isCash ? paid - t : 0;

            document.getElementById('cart-count').textContent = count + ' item';
            document.getElementById('sum-subtotal').textContent = fmt(t);
            document.getElementById('sum-total').textContent = fmt(t);
            document.getElementById('checkout-total').textContent = fmt(t);
            document.getElementById('sum-paid').textContent = fmt(paid);
            document.getElementById('sum-change').textContent = (change < 0 ? '-' + fmt(Math.abs(change)) : fmt(change));

            document.getElementById('cash-section').classList.toggle('hidden', !isCash);
            document.getElementById('row-paid').classList.toggle('hidden', !isCash);
            document.getElementById('row-change').classList.toggle('hidden', !isCash);
            document.getElementById('row-change').classList.toggle('text-success-600', change >= 0);
            document.getElementById('row-change').classList.toggle('text-danger-600', change < 0);

            updatePaymentUi();
            productEls.forEach((el, id) => updateCardStock(id));

            const checkoutBtn = document.getElementById('checkout-btn');
            if (checkoutBtn && checkoutBtn.dataset.busy !== '1') {
                checkoutBtn.disabled = count === 0 || (isCash && paid < t);
            }
        }

        function emptyState(on) {
            document.getElementById('cart-empty-state').style.display = on ? '' : 'none';
        }

        function setCardSelected(productId, on) {
            const el = productEls.get(productId);
            if (!el) return;
            const chip = el.querySelector('.pos-in-cart');
            if (chip) chip.classList.toggle('is-on', on);
            el.classList.toggle('border-orange-400', on);
            el.classList.toggle('bg-orange-50/40', on);
            el.classList.toggle('shadow-card-hover', on);
        }

        function stockClassFor(remaining, safety) {
            if (remaining <= 0) return 'font-semibold text-red-600';
            if (safety >= 0 && remaining <= safety) return 'font-semibold text-amber-600';
            return 'font-medium text-slate-500';
        }

        function updateCardStock(productId) {
            const el = productEls.get(productId);
            if (!el) return;

            const original = parseInt(el.dataset.stock, 10) || 0;
            const inCart = cartRows.get(productId)?.qty || 0;
            const remaining = Math.max(0, original - inCart);
            const safety = products[productId]?.safety ?? 0;

            const stockEl = el.querySelector('.pos-stock');
            if (stockEl) {
                stockEl.textContent = remaining;
                const stockText = stockEl.parentElement;
                stockText.classList.remove(
                    'font-semibold', 'text-red-600',
                    'font-semibold', 'text-amber-600',
                    'font-medium', 'text-slate-500',
                    'text-danger-600', 'text-warning-600', 'text-slate-500', 'text-ink-600'
                );
                stockClassFor(remaining, safety).split(' ').forEach(cls => stockText.classList.add(cls));
            }

            const qtyEls = el.querySelectorAll('.pos-incart-qty');
            qtyEls.forEach(qtyEl => { qtyEl.textContent = inCart; });
            const note = el.querySelector('.pos-incart-note');
            if (note) note.classList.toggle('hidden', inCart <= 0);

            const full = original > 0 && remaining <= 0;
            el.disabled = full;
            el.classList.toggle('opacity-60', full);
            el.classList.toggle('cursor-not-allowed', full);
            const overlay = el.querySelector('.pos-full-overlay');
            if (overlay) overlay.classList.toggle('is-on', full);
        }

        function syncRow(row, rowEl) {
            const qtyInput = rowEl.querySelector('.pos-qty');
            if (qtyInput) qtyInput.value = row.qty;

            const subtotal = rowEl.querySelector('.pos-row-subtotal');
            if (subtotal) subtotal.textContent = fmt(row.price * row.qty);

            const minus = rowEl.querySelector('.pos-minus');
            if (minus) minus.disabled = row.qty <= 1;
        }

        function appendRow(productId, qty) {
            const product = products[productId];
            const q = parseInt(qty, 10) || 0;
            if (!product || q < 1 || q > product.stock) return false;

            let row = cartRows.get(productId);
            if (row) {
                row.qty = Math.min(row.qty + q, product.stock);
                syncRow(row, row.row);
                updateTotal();
                return true;
            }

            const rowEl = document.createElement('div');
            rowEl.className = 'mb-2.5 rounded-xl border border-ink-200 bg-surface p-3';
            rowEl.dataset.productId = productId;
            rowEl.innerHTML = `
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-ink-900">${product.name}</p>
                        <p class="text-xs font-medium text-slate-500">Rp ${product.price.toLocaleString('id-ID')} <span class="font-normal text-ink-400">/ ${product.unit}</span></p>
                    </div>
                    <button type="button"
                        class="pos-remove shrink-0 cursor-pointer rounded p-1.5 text-ink-400 hover:bg-danger-50 hover:text-danger-600"
                        title="Hapus item dari keranjang" aria-label="Hapus item">
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                    </button>
                </div>
                <div class="mt-2.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <button type="button"
                            class="pos-minus flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-ink-200 text-ink-600 hover:bg-ink-100 disabled:cursor-not-allowed disabled:border-ink-200 disabled:text-ink-300 disabled:hover:bg-transparent"
                            title="Kurangi jumlah" aria-label="Kurangi jumlah"${q <= 1 ? ' disabled' : ''}>−</button>
                        <input type="number" name="items[${nextIndex}][quantity]" value="${q}" min="1" max="${product.stock}"
                            class="pos-qty h-8 w-14 rounded-lg border border-ink-300 px-1 text-center text-sm">
                        <button type="button" class="pos-plus flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-ink-200 text-ink-600 hover:bg-ink-100" title="Tambah jumlah" aria-label="Tambah jumlah">+</button>
                    </div>
                    <input type="hidden" name="items[${nextIndex}][product_id]" value="${product.id}">
                    <p class="pos-row-subtotal text-sm font-semibold tabular-nums text-ink-900">${fmt(product.price * q)}</p>
                </div>
            `;

            document.getElementById('cart-list').insertBefore(rowEl, document.getElementById('cart-empty-state'));

            const rowObj = { price: product.price, qty: q, row: rowEl };
            cartRows.set(productId, rowObj);
            if (window.LucideIcons) window.LucideIcons.initIcons();
            nextIndex++;
            emptyState(false);
            syncRow(rowObj, rowEl);
            updateTotal();
            return true;
        }

        function removeRow(productId) {
            const row = cartRows.get(productId);
            if (!row) return;
            row.row.remove();
            cartRows.delete(productId);
            setCardSelected(productId, false);
            updateTotal();
            emptyState(cartRows.size === 0);
        }

        document.querySelectorAll('[data-add-product]').forEach(btn => {
            btn.addEventListener('click', () => {
                const p = products[parseInt(btn.dataset.addProduct, 10)];
                if (!p) return;
                if (p.stock <= 0) {
                    pushToast('error', 'Stok ' + p.name + ' sedang habis.');
                    return;
                }
                if (appendRow(p.id, 1)) {
                    setCardSelected(p.id, true);
                }
            });
        });

        document.getElementById('cart-clear').addEventListener('click', () => {
            cartRows.forEach((row, id) => removeRow(id));
        });

        function cartRowContext(target, selector) {
            const node = target.closest(selector);
            if (!node) return null;
            const rowEl = node.closest('[data-product-id]');
            if (!rowEl) return null;
            const productId = parseInt(rowEl.dataset.productId, 10);
            const row = cartRows.get(productId);
            const product = products[productId];
            if (!row || !product) return null;
            return { node, rowEl, productId, row, product };
        }

        document.addEventListener('click', (event) => {
            const ctx = cartRowContext(event.target, '.pos-plus, .pos-minus, .pos-remove');
            if (!ctx) return;

            if (ctx.node.classList.contains('pos-remove')) {
                removeRow(ctx.productId);
                return;
            }

            if (ctx.node.classList.contains('pos-plus')) {
                if (ctx.row.qty < ctx.product.stock) {
                    ctx.row.qty++;
                    syncRow(ctx.row, ctx.rowEl);
                    updateTotal();
                } else if (ctx.product.stock > 0) {
                    pushToast('error', 'Stok maksimum ' + ctx.product.stock + ' ' + ctx.product.unit + ' untuk ' + ctx.product.name + ' sudah tercapai.');
                }
                return;
            }

            if (ctx.row.qty > 1) {
                ctx.row.qty--;
                syncRow(ctx.row, ctx.rowEl);
                updateTotal();
            }
        });

        document.addEventListener('change', (event) => {
            const ctx = cartRowContext(event.target, '.pos-qty');
            if (!ctx) return;

            const v = Math.max(1, Math.min(parseInt(ctx.node.value, 10) || 1, ctx.product.stock));
            ctx.row.qty = v;
            syncRow(ctx.row, ctx.rowEl);
            updateTotal();
        });

        document.querySelectorAll('input[name="delivery_type"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const isKirim = radio.dataset.delivery === '1';
                document.getElementById('delivery-fields').classList.toggle('hidden', !isKirim);
                document.getElementById('pickup-status').classList.toggle('hidden', isKirim);
            });
        });

        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', updateTotal);
        });

        document.getElementById('paid-amount').addEventListener('input', updateTotal);

        document.querySelectorAll('#quick-cash [data-cash]').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById('paid-amount');
                const totalPay = Math.round(total());

                if (btn.dataset.cash === 'pas') {
                    input.value = totalPay;
                } else if (btn.dataset.cash === '0') {
                    input.value = '';
                } else {
                    const addend = parseInt(btn.dataset.cash, 10);
                    const current = parseFloat(input.value) || 0;
                    input.value = Math.max(current + addend, 0);
                }

                input.dispatchEvent(new Event('input'));
            });
        });

        // NOTIF di dalam POS (substitusi alert native)
        const toastContainer = document.getElementById('pos-notices');

        function pushToast(type, message) {
            if (!toastContainer) return;
            const el = toastContainer.appendChild(document.createElement('div'));
            el.className = 'mb-2 flex items-start gap-2.5 rounded-lg border px-4 py-3 text-sm ' + (type === 'error'
                ? 'border-danger-200 bg-danger-50 text-danger-700'
                : 'border-success-200 bg-success-50 text-success-700');
            el.innerHTML = '<i data-lucide="' + (type === 'error' ? 'circle-alert' : 'check-circle') + '" class="mt-0.5 shrink-0"></i>' + message;
            if (window.LucideIcons) window.LucideIcons.initIcons();
            setTimeout(() => el.remove(), 4000);
        }

        // ---------- Pencarian & kategori ----------
        const searchInput = document.getElementById('pos-search');
        const searchClear = document.getElementById('pos-search-clear');
        let activeCat = '';

        const applyFilters = () => {
            const query = searchInput.value.toLowerCase().trim();
            productEls.forEach((el, id) => {
                const p = products[id];
                const haystack = (p.name + ' ' + (p.category || '') + ' ' + (p.unit || '')).toLowerCase();
                const nameHit = haystack.includes(query);
                const catHit = activeCat === '' ? true : String(p.category_id) === activeCat;
                const show = nameHit && catHit;
                el.style.display = show ? '' : 'none';
            });
            searchClear.classList.toggle('hidden', !searchInput.value);
        };

        searchInput.addEventListener('input', applyFilters);

        searchClear.addEventListener('click', () => {
            searchInput.value = '';
            searchInput.focus();
            applyFilters();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
            const target = event.target;
            const tag = target && target.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (target && target.isContentEditable)) return;
            event.preventDefault();
            searchInput.focus();
            searchInput.select();
        });

        document.querySelectorAll('.cat-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                document.querySelectorAll('.cat-chip').forEach(c => {
                    const on = c === chip;
                    c.classList.toggle('bg-accent-600', on);
                    c.classList.toggle('text-white', on);
                    c.classList.toggle('bg-ink-100', !on);
                    c.classList.toggle('text-ink-600', !on);
                    c.classList.toggle('hover:bg-ink-200', !on);
                });
                activeCat = chip.dataset.cat;
                applyFilters();
            });
        });

        // ---------- Anti double-submit ----------
        const posForm = document.getElementById('pos-form');
        const checkoutBtn = document.getElementById('checkout-btn');
        const checkoutLabel = document.getElementById('checkout-btn-label');

        posForm.addEventListener('submit', (event) => {
            if (checkoutBtn.dataset.busy === '1' || checkoutBtn.disabled) {
                event.preventDefault();
                return;
            }
            checkoutBtn.dataset.busy = '1';
            checkoutBtn.disabled = true;
            checkoutBtn.setAttribute('aria-busy', 'true');
            checkoutLabel.textContent = 'Memproses...';
        });

        if (oldItems.length) {
            oldItems.forEach(item => appendRow(parseInt(item.product_id, 10), parseInt(item.quantity, 10)));
        }

        if (document.querySelector('input[name="delivery_type"][value="dikirim"]').checked) {
            document.getElementById('delivery-fields').classList.remove('hidden');
            document.getElementById('pickup-status').classList.add('hidden');
        }

        updateTotal();
        applyFilters();
    </script>
@endsection
