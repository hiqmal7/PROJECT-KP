@extends('layouts.guest')

@section('title', 'Masuk — KAS-SAWARGI')

@section('content')
    <div class="card p-6 sm:p-8">
        <h2 class="text-lg font-bold tracking-tight text-slate-900">Masuk ke Aplikasi</h2>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Silakan masuk untuk mengelola toko.</p>

        @if ($errors->any())
            <div class="mt-4 flex items-start gap-2.5 rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700">
                <span class="mt-0.5"><i data-lucide="circle-alert"></i></span>
                <ul class="list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="label">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    autocomplete="email" class="input" placeholder="nama@contoh.com">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="label">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-accent-600 hover:text-accent-700 hover:underline">
                        Lupa Password?
                    </a>
                </div>
                <div class="relative" x-data="{ showPassword: false }">
                    <input type="password" name="password" id="password" required autocomplete="current-password"
                        x-bind:type="showPassword ? 'text' : 'password'"
                        class="input pr-11" placeholder="••••••••">
                    <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-ink-400 transition-colors hover:text-ink-700 focus:outline-none focus-visible:text-accent-600"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        :aria-pressed="showPassword.toString()">
                        <span x-show="!showPassword"><i data-lucide="eye"></i></span>
                        <span x-show="showPassword" x-cloak><i data-lucide="eye-off"></i></span>
                    </button>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                <input type="checkbox" name="remember" value="1"
                    class="h-4 w-4 rounded border-ink-300 text-accent-600 focus:ring-accent-500">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn btn-accent btn-lg w-full">
                <i data-lucide="log-in"></i>
                <span>Masuk</span>
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-xs text-white/40">Kasir · Pramuniaga · Owner</p>
@endsection