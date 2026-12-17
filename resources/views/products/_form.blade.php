<div class="space-y-5">
    <x-form-section title="Informasi Produk" icon="package"
        description="Identitas dasar produk yang tercatat di katalog toko.">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <label for="name" class="label">Nama Produk</label>
                <input type="text" name="name" id="name" value="{{ old('name', $product->name ?? '') }}" required
                    class="input @error('name') border-danger-500 @enderror"
                    placeholder="cth: Semen Tiga Roda 50kg">
                @error('name')
                    <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <x-combobox name="category_id" label="Kategori" :options="$categories"
                :value="$product->category_id ?? null" placeholder="-- Pilih Kategori --" required />

            <x-combobox name="supplier_id" label="Supplier" :options="$suppliers"
                :value="$product->supplier_id ?? null" placeholder="-- Pilih Supplier --" required
                help="Menentukan produk yang bisa dicatat pada barang masuk supplier tersebut." />
        </div>
    </x-form-section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-form-section title="Informasi Harga dan Satuan" icon="tag"
            description="Harga jual per satuan dan satuan penjualan produk.">
            <div class="space-y-4">
                <div x-data="priceInput(@js((string) old('price', $product->price ?? '')))">
                    <label for="price" class="label">Harga Jual (Rp)</label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center border-r border-ink-200 bg-ink-50/60 px-3 text-sm font-medium text-slate-500">
                            Rp
                        </span>
                        <input type="text" id="price" required inputmode="numeric" autocomplete="off"
                            :value="display" @input="onInput($event)" class="input pl-14"
                            placeholder="cth: 85.000">
                        <input type="hidden" name="price" :value="raw">
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500 sm:text-sm">Masukkan angka saja,
                        otomatis diberi pemisah ribuan.</p>
                    @error('price')
                        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="unit" class="label">Satuan</label>
                    <select name="unit" id="unit" required class="input @error('unit') border-danger-500 @enderror">
                        @foreach ($units as $unit)
                            <option value="{{ $unit }}"
                                {{ old('unit', $product->unit ?? '') == $unit ? 'selected' : '' }}>
                                {{ $unit }}
                            </option>
                        @endforeach
                    </select>
                    @error('unit')
                        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-form-section>

        <x-form-section title="Pengelolaan Stok" icon="layers"
            description="Pengaturan ambang stok untuk peringatan barang menipis.">
            <div class="space-y-4">
                <div>
                    <label for="safety_stock_limit" class="label">Batas Stok Aman</label>
                    <input type="number" name="safety_stock_limit" id="safety_stock_limit"
                        value="{{ old('safety_stock_limit', $product->safety_stock_limit ?? 0) }}" required min="0"
                        class="input @error('safety_stock_limit') border-danger-500 @enderror">
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500 sm:text-sm">Stok di bawah angka ini
                        akan ditandai sebagai "menipis".</p>
                    @error('safety_stock_limit')
                        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="minimum_stock" class="label">Stok Minimum</label>
                    <input type="number" name="minimum_stock" id="minimum_stock"
                        value="{{ old('minimum_stock', $product->minimum_stock ?? 0) }}" min="0"
                        class="input @error('minimum_stock') border-danger-500 @enderror">
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500 sm:text-sm">Digunakan untuk menentukan
                        stok menipis di halaman Stok Barang.</p>
                    @error('minimum_stock')
                        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-form-section>
    </div>
</div>
