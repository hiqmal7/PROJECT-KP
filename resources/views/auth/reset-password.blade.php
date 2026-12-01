@extends('layouts.guest')

@section('title', 'Reset Password — KAS-SAWARGI')

@section('content')
    <div class="card p-6 sm:p-8">
        <h2 class="text-lg font-bold tracking-tight text-slate-900">Reset Password</h2>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Buat password baru untuk akun Anda.</p>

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

        <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="label">Email</label>
                <input type="email" name="email" id="email" value="{{ $email }}" required autofocus
                    autocomplete="email" class="input" placeholder="nama@contoh.com">
            </div>

            <div>
                <label for="password" class="label">Password Baru</label>
                <input type="password" name="password" id="password" required minlength="8"
                    autocomplete="new-password" class="input" placeholder="Minimal 8 karakter">
            </div>

            <div>
                <label for="password_confirmation" class="label">Ulangi Password Baru</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                    autocomplete="new-password" class="input" placeholder="Ulangi password baru">
            </div>

            <button type="submit" class="btn btn-accent btn-lg w-full">
                <i data-lucide="key-round"></i>
                <span>Simpan Password Baru</span>
            </button>
        </form>
    </div>
@endsection