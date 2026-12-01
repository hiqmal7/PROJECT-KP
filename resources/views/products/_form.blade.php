<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="category_id" class="label">Kategori</label>
        <select name="category_id" id="category_id" required class="input">
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    {{ old('category_id', $product->category_id ?? '') == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="supplier_id" class="label">Supplier</label>
        <select name="supplier_id" id="supplier_id" required class="input">
            <option value="">-- Pilih Supplier --</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}"
                    {{ old('supplier_id', $product->supplier_id ?? '') == $supplier->id ? 'selected' : '' }}>
                    {{ $supplier->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">Menentukan produk yang bisa dicatat pada barang masuk supplier tersebut.</p>
        @error('supplier_id')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="label">Nama Produk</label>
        <input type="text" name="name" id="name" value="{{ old('name', $product->name ?? '') }}" required
            class="input" placeholder="cth: Semen Tiga Roda 50kg">
        @error('name')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="price" class="label">Harga Jual (Rp)</label>
        <input type="number" name="price" id="price" value="{{ old('price', $product->price ?? '') }}" required
            min="0" step="any" class="input" placeholder="Harga jual per satuan">
        @error('price')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit" class="label">Satuan</label>
        <select name="unit" id="unit" required class="input">
            @foreach ($units as $unit)
                <option value="{{ $unit }}" {{ old('unit', $product->unit ?? '') == $unit ? 'selected' : '' }}>
                    {{ $unit }}
                </option>
            @endforeach
        </select>
        @error('unit')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="safety_stock_limit" class="label">Batas Stok Aman</label>
        <input type="number" name="safety_stock_limit" id="safety_stock_limit"
            value="{{ old('safety_stock_limit', $product->safety_stock_limit ?? 0) }}" required min="0" class="input">
        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">Stok di bawah angka ini akan ditandai sebagai "menipis".</p>
        @error('safety_stock_limit')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="minimum_stock" class="label">Stok Minimum</label>
        <input type="number" name="minimum_stock" id="minimum_stock"
            value="{{ old('minimum_stock', $product->minimum_stock ?? 0) }}" min="0" class="input">
        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">Digunakan untuk menentukan stok menipis di halaman Stok Barang.</p>
        @error('minimum_stock')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>