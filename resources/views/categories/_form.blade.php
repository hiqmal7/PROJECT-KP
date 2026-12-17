<div class="space-y-4">
    <div>
        <label for="name" class="label">Nama Kategori</label>
        <input type="text" name="name" id="name" value="{{ old('name', $category->name ?? '') }}" required
            class="input @error('name') border-danger-500 @enderror" placeholder="cth: Semen & Bahan Bangunan">
        @error('name')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="label">Deskripsi</label>
        <textarea name="description" id="description" rows="4"
            class="input @error('description') border-danger-500 @enderror"
            placeholder="cth: Kelompok material untuk konstruksi bangunan">{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>
