<div class="space-y-4">
    <div>
        <label for="name" class="label">Nama Supplier</label>
        <input type="text" name="name" id="name" value="{{ old('name', $supplier->name ?? '') }}" required
            class="input" placeholder="cth: PT Semen Indonesia">
        @error('name')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="label">Telepon</label>
        <input type="text" name="phone" id="phone" value="{{ old('phone', $supplier->phone ?? '') }}"
            class="input" placeholder="cth: 0812-3456-7890">
        @error('phone')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="address" class="label">Alamat</label>
        <textarea name="address" id="address" rows="3"
            class="input">{{ old('address', $supplier->address ?? '') }}</textarea>
        @error('address')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>