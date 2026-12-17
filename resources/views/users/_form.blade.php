<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="label">Nama Lengkap</label>
        <input type="text" name="name" id="name" value="{{ old('name', $user->name ?? '') }}" required
            class="input" placeholder="cth: Budi Santoso">
        @error('name')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="label">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email', $user->email ?? '') }}" required
            class="input" placeholder="nama@contoh.com">
        @error('email')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="label">Role</label>
        @if (isset($user) && auth()->id() === $user->id)
            <input type="hidden" name="role" value="{{ old('role', $user->role->value) }}">
            <select id="role" disabled class="input opacity-60">
                <option selected>{{ ucfirst($user->role->value) }}</option>
            </select>
            <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">
                Role akun sendiri tidak dapat diubah.
            </p>
        @else
            <select name="role" id="role" required class="input">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" {{ old('role', $user->role->value ?? '') === $role->value ? 'selected' : '' }}>
                        {{ ucfirst($role->value) }}
                    </option>
                @endforeach
            </select>
            @error('role')
                <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div>
        <label for="password" class="label">{{ isset($user) ? 'Password Baru (opsional)' : 'Password' }}</label>
        <input type="password" name="password" id="password"
            {{ isset($user) ? '' : 'required' }} minlength="8" autocomplete="new-password"
            class="input" placeholder="{{ isset($user) ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' }}">
        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 leading-relaxed">
            @if (isset($user))
                Untuk reset password kasir yang lupa password, isi password baru di sini tanpa perlu email.
            @else
                Kasir/pramuniaga yang lupa password nanti bisa di-reset oleh owner lewat halaman ini.
            @endif
        </p>
        @error('password')
            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>