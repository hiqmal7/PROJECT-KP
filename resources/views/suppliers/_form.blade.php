<div class="space-y-4">
    <div>
        <label for="name" class="label">Nama Supplier</label>
        <input type="text" name="name" id="name" value="{{ old('name', $supplier->name ?? '') }}" required
            class="input @error('name') border-danger-500 @enderror" placeholder="cth: PT Semen Indonesia">
        @error('name')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="label">Telepon</label>
        <input type="tel" name="phone" id="phone" inputmode="tel" autocomplete="tel"
            value="{{ old('phone', $supplier->phone ?? '') }}"
            class="input @error('phone') border-danger-500 @enderror" placeholder="cth: 0812 3456 7890">
        @error('phone')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="address" class="label">Alamat</label>
        <textarea name="address" id="address" rows="4"
            class="input @error('address') border-danger-500 @enderror"
            placeholder="cth: Jl. Raya Sawargi No. 12, Bandung">{{ old('address', $supplier->address ?? '') }}</textarea>
        @error('address')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>
