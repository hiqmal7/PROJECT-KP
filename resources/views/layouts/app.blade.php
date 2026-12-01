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

        <style>
            @media print {
                nav, aside, header, .no-print, body > script {
                    display: none !important;
                }

                body, main {
                    background: #fff !important;
                }

                main, main > div {
                    padding: 0 !important;
                    max-width: 100% !important;
                    margin: 0 !important;
                }

                .table-print th, .table-print td {
                    border: 1px solid #000 !important;
                }
            }
        </style>
    </head>

    @php
        $active = fn (string $pattern) => request()->routeIs($pattern) ? 'nav-link-active' : '';

        $pageTitles = [
            'dashboard' => 'Dashboard',
            'transactions.*' => 'Transaksi Kasir',
            'stock-ins.*' => 'Barang Masuk',
            'deliveries.*' => 'Pengiriman',
            'stock-movements.*' => 'Mutasi Stok',
            'damaged-items.*' => 'Barang Rusak / Hilang',
            'reports.sales' => 'Laporan Penjualan',
            'reports.inventory' => 'Laporan Stok',
            'reports.stock-movements' => 'Laporan Mutasi',
            'reports.deliveries' => 'Laporan Pengiriman',
            'categories.*' => 'Master Data · Kategori',
            'suppliers.*' => 'Master Data · Supplier',
            'products.*' => 'Master Data · Produk',
            'users.*' => 'Kelola Pengguna',
        ];

        $pageTitle = 'KAS-SAWARGI';
        foreach ($pageTitles as $pattern => $label) {
            if (request()->routeIs($pattern)) {
                $pageTitle = $label;
                break;
            }
        }
    @endphp

    <body class="min-h-screen antialiased">
        <div class="flex min-h-screen">
            <aside id="app-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 -translate-x-full flex-col overflow-hidden border-r border-white/10 bg-slate-900 text-white transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
                <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-4">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-accent-600 text-[18px] shadow-card">
                            <i data-lucide="hard-hat"></i>
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block truncate text-[15px] font-bold tracking-tight">KAS-SAWARGI</span>
                            <span class="block truncate text-[11px] text-white/50">Toko Bangunan Sawargi Jaya</span>
                        </span>
                    </a>
                    <button type="button" id="sidebar-close"
                        class="shrink-0 rounded-lg p-1.5 text-white/60 transition duration-200 hover:bg-white/10 hover:text-white lg:hidden"
                        aria-label="Tutup menu">
                        <i data-lucide="x"></i>
                    </button>
                </div>

                <nav class="hide-scrollbar flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 py-5">
                    <div>
                        <p class="side-label px-3">Utama</p>
                        <a href="{{ route('dashboard') }}" class="nav-link {{ $active('dashboard') }}">
                            <i data-lucide="layout-dashboard"></i>
                            <span>Dashboard</span>
                        </a>
                        @if (auth()->user()->isOwner())
                            <a href="{{ route('stocks.index') }}" class="nav-link {{ $active('stocks.*') }}">
                                <i data-lucide="layers"></i>
                                <span>Stok Barang</span>
                            </a>
                        @endif
                    </div>

                    @auth
                        @if (auth()->user()->isKasir())
                            <div>
                                <p class="side-label px-3">Penjualan</p>
                                <a href="{{ route('transactions.create') }}" class="nav-link nav-link-active-soft {{ $active('transactions.create') }}">
                                    <i data-lucide="shopping-cart"></i>
                                    <span>Transaksi</span>
                                </a>
                                <a href="{{ route('transactions.index') }}" class="nav-link {{ $active('transactions.index') }}">
                                    <i data-lucide="receipt-text"></i>
                                    <span>Riwayat Transaksi</span>
                                </a>
                            </div>
                        @endif

                        @if (auth()->user()->isPramuniaga() || auth()->user()->isOwner())
                            <div>
                                <p class="side-label px-3">Operasi</p>
                                @if (auth()->user()->isPramuniaga())
                                    <a href="{{ route('stock-ins.create') }}" class="nav-link {{ $active('stock-ins.create') }}">
                                        <i data-lucide="package-plus"></i>
                                        <span>Input Barang Masuk</span>
                                    </a>
                                @endif
                                <a href="{{ route('stock-ins.index') }}" class="nav-link {{ $active('stock-ins.index') }}">
                                    <i data-lucide="package"></i>
                                    <span>Riwayat Barang Masuk</span>
                                </a>
                                <a href="{{ route('deliveries.index') }}" class="nav-link {{ $active('deliveries.index') }}">
                                    <i data-lucide="truck"></i>
                                    <span>Pengiriman</span>
                                </a>
                                <a href="{{ route('stock-movements.index') }}" class="nav-link {{ $active('stock-movements.index') }}">
                                    <i data-lucide="arrow-down-up"></i>
                                    <span>Mutasi Stok</span>
                                </a>
                                <a href="{{ route('damaged-items.index') }}" class="nav-link {{ $active('damaged-items.*') }}">
                                    <i data-lucide="alert-triangle"></i>
                                    <span>Barang Rusak</span>
                                </a>
                            </div>
                        @endif

                        @if (auth()->user()->isOwner())
                            <div>
                                <p class="side-label px-3">Master Data</p>
                                <a href="{{ route('products.index') }}" class="nav-link {{ $active('products.*') }}">
                                    <i data-lucide="package"></i>
                                    <span>Produk</span>
                                </a>
                                <a href="{{ route('categories.index') }}" class="nav-link {{ $active('categories.*') }}">
                                    <i data-lucide="tag"></i>
                                    <span>Kategori</span>
                                </a>
                                <a href="{{ route('suppliers.index') }}" class="nav-link {{ $active('suppliers.*') }}">
                                    <i data-lucide="warehouse"></i>
                                    <span>Supplier</span>
                                </a>
                            </div>

                            <div>
                                <p class="side-label px-3">Laporan</p>
                                <a href="{{ route('reports.sales') }}" class="nav-link {{ $active('reports.sales') }}">
                                    <i data-lucide="bar-chart-3"></i>
                                    <span>Laporan Penjualan</span>
                                </a>
                                <a href="{{ route('reports.inventory') }}" class="nav-link {{ $active('reports.inventory') }}">
                                    <i data-lucide="boxes"></i>
                                    <span>Laporan Stok</span>
                                </a>
                                <a href="{{ route('reports.stock-movements') }}" class="nav-link {{ $active('reports.stock-movements') }}">
                                    <i data-lucide="notebook-text"></i>
                                    <span>Laporan Mutasi</span>
                                </a>
                                <a href="{{ route('reports.deliveries') }}" class="nav-link {{ $active('reports.deliveries') }}">
                                    <i data-lucide="truck"></i>
                                    <span>Laporan Pengiriman</span>
                                </a>
                            </div>
                        @endif

                        <div>
                            <p class="side-label px-3">Akun</p>
                            @if (auth()->user()->isOwner())
                                <a href="{{ route('users.index') }}" class="nav-link {{ $active('users.*') }}">
                                    <i data-lucide="users"></i>
                                    <span>Kelola Pengguna</span>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="nav-link w-full text-left">
                                    <i data-lucide="log-out"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    @endauth
                </nav>

                <div class="shrink-0 border-t border-white/10 p-4">
                    @auth
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-sm font-semibold text-white">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="min-w-0 leading-tight">
                                <span class="block truncate text-sm font-medium">{{ auth()->user()->name }}</span>
                                <span class="block text-[11px] uppercase tracking-wide text-white/50">{{ auth()->user()->role->value }}</span>
                            </span>
                        </div>
                    @else
                        <p class="text-[11px] leading-snug text-white/40">Kasir · Pramuniaga · Owner</p>
                    @endauth
                </div>
            </aside>

            <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-ink-950/60 backdrop-blur-sm lg:hidden"></div>

            <div class="flex min-w-0 flex-1 flex-col">
                <header
                    class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-ink-200 bg-surface/90 px-4 backdrop-blur transition duration-200 lg:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" id="sidebar-open"
                            class="shrink-0 rounded-lg border border-ink-200 p-2 text-ink-600 transition duration-200 hover:bg-ink-100 hover:text-ink-900 lg:hidden"
                            aria-label="Buka menu">
                            <i data-lucide="menu"></i>
                        </button>
                        <h2 class="truncate text-sm sm:text-base font-semibold tracking-tight text-slate-900">{{ $pageTitle }}</h2>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        @auth
                            <div class="hidden items-center gap-2.5 sm:flex">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-accent-100 text-xs font-semibold text-accent-700">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </span>
                                <div class="leading-tight">
                                    <p class="max-w-[160px] truncate text-sm font-medium text-ink-900">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">{{ auth()->user()->role->value }}</p>
                                </div>
                            </div>
                        @endauth
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-9">
                    <div class="mx-auto w-full max-w-[1536px]">
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        <x-toast />
        <x-confirm-modal />

        <script>
            (function () {
                const drawer = document.getElementById('app-sidebar');
                const overlay = document.getElementById('sidebar-overlay');

                function openDrawer() {
                    if (!drawer) return;
                    drawer.classList.remove('-translate-x-full');
                    drawer.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                }

                function closeDrawer() {
                    if (!drawer) return;
                    drawer.classList.add('-translate-x-full');
                    drawer.classList.remove('translate-x-0');
                    overlay.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }

                document.getElementById('sidebar-open')?.addEventListener('click', openDrawer);
                document.getElementById('sidebar-close')?.addEventListener('click', closeDrawer);
                overlay?.addEventListener('click', closeDrawer);
                drawer?.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', closeDrawer);
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') closeDrawer();
                });
            })();
        </script>
    </body>
</html>
