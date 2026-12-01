<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', config('app.name', 'KAS-SAWARGI'))</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
            rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>

    <body class="relative flex min-h-screen items-center justify-center bg-slate-900 px-4 py-10 antialiased">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-accent-600/20 to-transparent"></div>

        <main class="w-full max-w-md">
            <div class="mb-8 flex flex-col items-center text-center">
                <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-600 text-[26px] text-white shadow-pop">
                    <i data-lucide="hard-hat"></i>
                </span>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">KAS-SAWARGI</h1>
                <p class="mt-1 text-xs sm:text-sm leading-relaxed text-white/50">Toko Bangunan Sawargi Jaya</p>
            </div>

            @yield('content')
        </main>
    </body>
</html>
