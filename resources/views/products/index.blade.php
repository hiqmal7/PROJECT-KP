@extends('layouts.app')

@section('title', 'Daftar Produk')

@section('content')
    <x-page-header title="Produk" subtitle="Kelola daftar produk, supplier, dan batas stok aman.">
        <x-slot:actions>
            <x-button :href="route('products.create')" variant="accent" icon="plus">Tambah Produk</x-button>
        </x-slot:actions>
    </x-page-header>

    <div x-data="productsTable()" x-init="initTable()">
        {{-- Search --}}
        <div class="card p-4 mb-4">
            <div class="relative w-full sm:w-72">
                <label for="search" class="sr-only">Cari produk</label>
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-ink-400"></i>
                <input
                    type="text"
                    id="search"
                    name="search"
                    x-model="search"
                    @input.debounce.300ms="fetchProducts()"
                    class="input pl-10 pr-4"
                    placeholder="Cari nama produk..."
                >
            </div>
        </div>

        {{-- Table --}}
        <div class="table-wrap table-wrap-sticky">
            <template x-if="loading">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-14 text-center">No</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th class="text-right">Stok</th>
                            <th class="text-right">Batas Aman</th>
                            <th class="text-right">Harga</th>
                            <th>Satuan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-slate-500">
                                <i data-lucide="loader" class="h-6 w-6 mx-auto animate-spin text-accent-600"></i>
                                <p class="mt-2">Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </template>

            <template x-if="!loading">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-14 text-center">No</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th class="text-right">Stok</th>
                            <th class="text-right">Batas Aman</th>
                            <th class="text-right">Harga</th>
                            <th>Satuan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody x-ref="tbody"></tbody>
                </table>
            </template>
        </div>

        {{-- Pagination --}}
        <div class="mt-4" x-show="!loading" x-transition x-ref="pagination">
            <x-pagination :paginator="$products" :show-info="false" />
        </div>
    </div>
@endsection

@push('scripts')
<script>
// Alpine.start() berjalan pada module script (deferred) SEBELUM DOMContentLoaded,
// sehingga registrasi komponen wajib dilakukan saat event alpine:init.
document.addEventListener('alpine:init', () => {
    const initialProducts = @json($products->items());
    const initialPagination = @json($products->toArray());
    const initialSearch = @json($search);
    const editRoute = "{{ route('products.edit', ':id') }}";
    const destroyRoute = "{{ route('products.destroy', ':id') }}";
    const activateRoute = "{{ route('products.activate', ':id') }}";
    const indexRoute = "{{ route('products.index') }}";
    const csrfToken = "{{ csrf_token() }}";

    Alpine.data('productsTable', () => ({
        products: initialProducts,
        pagination: initialPagination,
        search: initialSearch,
        loading: false,

        initTable() {
            // $nextTick: template x-if (tbody) baru dirender Alpine setelah x-init.
            this.$nextTick(() => {
                this.renderTable();
                this.renderPagination();
            });
        },

        renderTable() {
            const tbody = this.$refs.tbody;
            if (!tbody) return;

            if (!this.products || this.products.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="10" class="px-4 py-8">
                            <div class="flex flex-col items-center justify-center gap-3 text-center">
                                <i data-lucide="package" class="h-12 w-12 text-ink-300"></i>
                                <div>
                                    <p class="text-sm font-medium text-ink-900">Belum ada produk terdaftar</p>
                                    <p class="text-xs text-slate-500">Tambahkan produk pertama Anda.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
                this.$nextTick(() => window.LucideIcons?.initIcons());
                return;
            }

            const perPage = this.pagination?.per_page || this.products.length;
            const offset = ((this.pagination?.current_page || 1) - 1) * perPage;

            tbody.innerHTML = this.products.map((product, index) => `
                <tr class="${product.is_active ? '' : 'opacity-60'} hover:bg-ink-50/70 transition-colors">
                    <td class="text-center">${offset + index + 1}</td>
                    <td class="font-medium text-ink-900">${this.escapeHtml(product.name)}</td>
                    <td>${this.escapeHtml(product.category?.name || '—')}</td>
                    <td>${this.escapeHtml(product.supplier?.name || '—')}</td>
                    <td class="text-right">
                        ${product.stock <= product.safety_stock_limit
                            ? `<span class="badge ${product.stock === 0 ? 'badge-danger' : 'badge-warning'}">${product.stock}</span>`
                            : product.stock}
                    </td>
                    <td class="text-right">${product.safety_stock_limit}</td>
                    <td class="text-right font-semibold">Rp ${this.formatNumber(product.price)}</td>
                    <td>${this.escapeHtml(product.unit)}</td>
                    <td>
                        ${product.is_active 
                            ? '<span class="badge badge-success">Aktif</span>'
                            : '<span class="badge badge-neutral">Nonaktif</span>'}
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="${editRoute.replace(':id', product.id)}" class="btn btn-ghost btn-icon" aria-label="Edit ${this.escapeHtml(product.name)}"><i data-lucide="pencil"></i></a>
                            ${product.is_active 
                                ? `<form method="POST" action="${destroyRoute.replace(':id', product.id)}" onsubmit="return confirm('Nonaktifkan produk ${this.escapeHtml(product.name)}?')">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn btn-ghost btn-icon text-danger-600 hover:bg-danger-50" aria-label="Nonaktifkan ${this.escapeHtml(product.name)}"><i data-lucide="trash-2"></i></button>
                                </form>`
                                : `<form method="POST" action="${activateRoute.replace(':id', product.id)}" onsubmit="return confirm('Aktifkan kembali produk ${this.escapeHtml(product.name)}?')">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="PATCH">
                                    <button type="submit" class="btn btn-ghost btn-icon text-success-600 hover:bg-success-50" aria-label="Aktifkan ${this.escapeHtml(product.name)}"><i data-lucide="check-circle"></i></button>
                                </form>`
                            }
                        </div>
                    </td>
                </tr>
            `).join('');

            this.$nextTick(() => window.LucideIcons?.initIcons());
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        },

        async fetchProducts() {
            this.loading = true;
            this.$nextTick(() => window.LucideIcons?.initIcons());
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            params.set('page', 1);

            try {
                const response = await fetch(`${indexRoute}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json();
                this.products = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching products:', error);
            } finally {
                // Render SETELAH loading=false agar template x-if (tbody)
                // sudah kembali ke DOM sebelum diisi baris.
                this.loading = false;
                this.$nextTick(() => {
                    this.renderTable();
                    this.renderPagination();
                });
            }
        },

        async changePage(page) {
            if (page < 1 || page > this.pagination.last_page) return;
            this.loading = true;
            this.$nextTick(() => window.LucideIcons?.initIcons());
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            params.set('page', page);

            try {
                const response = await fetch(`${indexRoute}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json();
                this.products = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching products:', error);
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    this.renderTable();
                    this.renderPagination();
                });
            }
        },

        renderPagination() {
            const paginationContainer = this.$refs.pagination;
            if (!paginationContainer) return;

            const p = this.pagination;
            if (!p) return;

            let html = '<nav role="navigation" aria-label="Navigasi Halaman" class="no-print">';

            // Desktop: Full Navigation
            html += '<div class="hidden sm:flex sm:flex-1 sm:flex-wrap sm:gap-3 sm:items-center sm:justify-end">';

            // Navigation
            html += '<div class="inline-flex items-center gap-1 rounded-lg border border-ink-200 bg-surface overflow-hidden shadow-sm">';

            // Previous Page
            if (p.current_page <= 1) {
                html += '<span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-400 cursor-not-allowed"><i data-lucide="chevron-left" class="h-4 w-4"></i></span>';
            } else {
                html += `<a href="#" data-page="${p.current_page - 1}" rel="prev" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman sebelumnya"><i data-lucide="chevron-left" class="h-4 w-4"></i></a>`;
            }

            // Page Numbers
            for (let page = 1; page <= p.last_page; page++) {
                if (page === p.current_page) {
                    html += `<span aria-current="page" class="inline-flex items-center px-3 py-2 text-sm font-semibold text-white bg-accent-600 border border-accent-600">${page}</span>`;
                } else {
                    html += `<a href="#" data-page="${page}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman ${page}">${page}</a>`;
                }
            }

            // Next Page
            if (p.current_page >= p.last_page) {
                html += '<span aria-disabled="true" aria-label="Halaman selanjutnya" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-400 cursor-not-allowed"><i data-lucide="chevron-right" class="h-4 w-4"></i></span>';
            } else {
                html += `<a href="#" data-page="${p.current_page + 1}" rel="next" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman selanjutnya"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>`;
            }

            html += '</div>'; // Navigation
            html += '</div>'; // Desktop

            // Mobile: Previous/Next only
            html += '<div class="flex gap-2 items-center justify-between sm:hidden">';
            if (p.current_page <= 1) {
                html += '<span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-400 bg-surface border border-ink-200 cursor-not-allowed rounded-lg leading-5" aria-disabled="true"><i data-lucide="chevron-left" class="h-4 w-4"></i><span>Sebelumnya</span></span>';
            } else {
                html += `<a href="#" data-page="${p.current_page - 1}" rel="prev" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-700 bg-surface border border-ink-300 rounded-lg leading-5 hover:bg-ink-50 hover:text-ink-900 hover:border-ink-400 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-accent-500 active:bg-ink-100 transition-all duration-150 pagination-link" aria-label="Halaman sebelumnya"><i data-lucide="chevron-left" class="h-4 w-4"></i><span>Sebelumnya</span></a>`;
            }
            if (p.current_page >= p.last_page) {
                html += '<span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-400 bg-surface border border-ink-200 cursor-not-allowed rounded-lg leading-5" aria-disabled="true"><span>Selanjutnya</span><i data-lucide="chevron-right" class="h-4 w-4"></i></span>';
            } else {
                html += `<a href="#" data-page="${p.current_page + 1}" rel="next" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-700 bg-surface border border-ink-300 rounded-lg leading-5 hover:bg-ink-50 hover:text-ink-900 hover:border-ink-400 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-accent-500 active:bg-ink-100 transition-all duration-150 pagination-link" aria-label="Halaman selanjutnya"><span>Selanjutnya</span><i data-lucide="chevron-right" class="h-4 w-4"></i></a>`;
            }
            html += '</div>';

            html += '</nav>';

            paginationContainer.innerHTML = html;

            this.$nextTick(() => window.LucideIcons?.initIcons());
        },
    }));

    document.addEventListener('click', async (e) => {
        const paginationLink = e.target.closest('.pagination-link');
        if (paginationLink && paginationLink.hasAttribute('data-page')) {
            e.preventDefault();
            const page = parseInt(paginationLink.getAttribute('data-page'));
            const container = paginationLink.closest('[x-data]');
            if (container) {
                const component = Alpine.$data(container);
                if (component) {
                    await component.changePage(page);
                }
            }
        }
    });
});
</script>
@endpush