@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
    <x-page-header title="Kelola Pengguna" subtitle="Tambah, ubah, reset password, dan nonaktifkan akun kasir, pramuniaga, dan owner.">
        <x-slot:actions>
            <x-button :href="route('users.create')" variant="accent" icon="user-plus">Tambah Akun</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[220px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                    <i data-lucide="search"></i>
                </span>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau email..."
                    class="input pl-10">
            </div>
            <x-button type="submit" icon="search">Cari</x-button>
            @if ($search)
                <x-button :href="route('users.index')" variant="ghost" icon="x">Reset</x-button>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="{{ $user->is_active ? '' : 'opacity-60' }}">
                        <td>
                            <span class="font-medium text-ink-900">{{ $user->name }}</span>
                            @if ($user->is(auth()->user()))
                                <x-badge variant="info" class="ml-2">Anda</x-badge>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <x-badge :variant="$user->isOwner() ? 'info' : ($user->isKasir() ? 'success' : 'warning')" :dot="true">
                                {{ ucfirst($user->role->value) }}
                            </x-badge>
                        </td>
                        <td>
                            @if ($user->is_active)
                                <x-badge variant="success" :dot="true">Aktif</x-badge>
                            @else
                                <x-badge variant="neutral" :dot="true">Nonaktif</x-badge>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <x-button :href="route('users.edit', $user)" variant="ghost" size="icon"
                                    icon="pencil" aria-label="Edit {{ $user->name }}" />
                                @unless ($user->is(auth()->user()))
                                    @if ($user->is_active)
                                        <form method="POST" action="{{ route('users.destroy', $user) }}"
                                            data-confirm="Nonaktifkan akun {{ $user->name }}? Akun nonaktif tidak bisa masuk ke aplikasi.">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="icon" icon="trash-2"
                                                class="text-danger-600 hover:bg-danger-50" aria-label="Nonaktifkan {{ $user->name }}" />
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('users.activate', $user) }}"
                                            data-confirm="Aktifkan kembali akun {{ $user->name }}?">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="ghost" size="icon" icon="check-circle"
                                                class="text-success-600 hover:bg-success-50" aria-label="Aktifkan {{ $user->name }}" />
                                        </form>
                                    @endif
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="users" title="Belum ada akun terdaftar"
                                message="Tambahkan akun pertama Anda (kasir, pramuniaga, atau owner).">
                                <x-button :href="route('users.create')" variant="accent" icon="user-plus">
                                    Tambah Akun
                                </x-button>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endsection