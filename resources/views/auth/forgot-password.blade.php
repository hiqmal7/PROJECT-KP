@extends('layouts.guest')

@section('title', 'Lupa Password — KAS-SAWARGI')

@section('content')
    <div class="card p-6 sm:p-8">
        <h2 class="text-lg font-bold tracking-tight text-slate-900">Lupa Password</h2>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Masukkan email akun Anda, kami akan mengirimkan tautan untuk mengatur ulang password.</p>

        @if (session('status'))
            <div class="mt-4 flex items-start gap-2.5 rounded-lg border border-success-200 bg-success-50 p-3 text-sm text-success-700">
                <span class="mt-0.5"><i data-lucide="check-circle"></i></span>
                <div>{{ session('status') }}</div>
            </div>
        @endif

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

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="label">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    autocomplete="email" class="input" placeholder="nama@contoh.com">
            </div>

            <button type="submit" class="btn btn-accent btn-lg w-full">
                <i data-lucide="mail"></i>
                <span>Kirim Tautan Reset</span>
            </button>
        </form>

        <p class="mt-5 text-center text-sm">
            <a href="{{ route('login') }}" class="font-medium text-accent-600 hover:text-accent-700 hover:underline">
                &larr; Kembali ke Login
            </a>
        </p>
    </div>
@endsection