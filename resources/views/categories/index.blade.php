@extends('layouts.app')

@section('title', 'Daftar Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompokkan produk agar mudah dikelola.">
        <x-slot:actions>
            <x-button :href="route('categories.create')" variant="accent" icon="plus">Tambah Kategori</x-button>
        </x-slot:actions>
    </x-page-header>

    <div x-data="categoriesTable()" x-init="initTable()">
        {{-- Search --}}
        <div class="card p-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="relative w-full sm:w-72">
                    <label for="search" class="sr-only">Cari kategori</label>
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-ink-400"></i>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        x-model="search"
                        @input.debounce.300ms="fetchCategories()"
                        class="input pl-10 pr-4"
                        placeholder="Cari nama kategori..."
                    >
                </div>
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
                            <th class="text-right">Jumlah Produk</th>
                            <th>Deskripsi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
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
                            <th class="text-right">Jumlah Produk</th>
                            <th>Deskripsi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody x-ref="tbody"></tbody>
                </table>
            </template>
        </div>

        {{-- Pagination --}}
        <div class="mt-4" x-show="!loading" x-transition x-ref="pagination">
            <x-pagination :paginator="$categories" :show-info="false" />
        </div>
    </div>
@endsection

@push('scripts')
<script>
// Alpine.start() berjalan pada module script (deferred) SEBELUM DOMContentLoaded,
// sehingga registrasi komponen wajib dilakukan saat event alpine:init.
document.addEventListener('alpine:init', () => {
    // Pre-compute JSON data in PHP
    const initialCategories = @json($categories->items());
    const initialPagination = @json($categories->toArray());
    const initialSearch = @json($search);
    const editRoute = "{{ route('categories.edit', ':id') }}";
    const destroyRoute = "{{ route('categories.destroy', ':id') }}";
    const indexRoute = "{{ route('categories.index') }}";
    const csrfToken = "{{ csrf_token() }}";

    Alpine.data('categoriesTable', () => ({
        categories: initialCategories,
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

            if (!this.categories || this.categories.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-4 py-8">
                            <div class="flex flex-col items-center justify-center gap-3 text-center">
                                <i data-lucide="tag" class="h-12 w-12 text-ink-300"></i>
                                <div>
                                    <p class="text-sm font-medium text-ink-900">Kategori tidak ditemukan</p>
                                    <p class="text-xs text-slate-500">Tidak ada kategori yang sesuai pencarian Anda.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
                this.$nextTick(() => window.LucideIcons?.initIcons());
                return;
            }

            const perPage = this.pagination?.per_page || this.categories.length;
            const offset = ((this.pagination?.current_page || 1) - 1) * perPage;

            tbody.innerHTML = this.categories.map((category, index) => `
                <tr class="hover:bg-ink-50/70 transition-colors">
                    <td class="text-center">${offset + index + 1}</td>
                    <td class="font-medium text-ink-900">${this.escapeHtml(category.name)}</td>
                    <td class="text-right">
                        <span class="badge badge-neutral">${category.products_count}</span>
                    </td>
                    <td>${this.escapeHtml(category.description || '-')}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="${editRoute.replace(':id', category.id)}" class="btn btn-ghost btn-icon" aria-label="Edit ${this.escapeHtml(category.name)}"><i data-lucide="pencil"></i></a>
                            <form method="POST" action="${destroyRoute.replace(':id', category.id)}" onsubmit="return confirm('Hapus kategori ${this.escapeHtml(category.name)}?')">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-ghost btn-icon text-danger-600 hover:bg-danger-50" aria-label="Hapus ${this.escapeHtml(category.name)}"><i data-lucide="trash-2"></i></button>
                            </form>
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

        async fetchCategories() {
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
                this.categories = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching categories:', error);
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
                this.categories = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching categories:', error);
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

    // Handle pagination clicks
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