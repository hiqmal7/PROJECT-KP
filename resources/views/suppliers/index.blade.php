@extends('layouts.app')

@section('title', 'Daftar Supplier')

@section('content')
    <x-page-header title="Supplier" subtitle="Kelola pemasok barang toko.">
        <x-slot:actions>
            <x-button :href="route('suppliers.create')" variant="accent" icon="plus">Tambah Supplier</x-button>
        </x-slot:actions>
    </x-page-header>

    <div x-data="suppliersTable()" x-init="initTable()">
        {{-- Search --}}
        <div class="card p-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="relative w-full sm:w-72">
                    <label for="search" class="sr-only">Cari supplier</label>
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-ink-400"></i>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        x-model="search"
                        @input.debounce.300ms="fetchSuppliers()"
                        class="input pl-10 pr-4"
                        placeholder="Cari nama, telepon, atau alamat..."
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
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th class="text-right">Jumlah Barang Masuk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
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
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th class="text-right">Jumlah Barang Masuk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody x-ref="tbody"></tbody>
                </table>
            </template>
        </div>

        {{-- Pagination --}}
        <div class="mt-4" x-show="!loading" x-transition x-ref="pagination">
            <x-pagination :paginator="$suppliers" :show-info="false" />
        </div>
    </div>
@endsection

@push('scripts')
<script>
// Alpine.start() berjalan pada module script (deferred) SEBELUM DOMContentLoaded,
// sehingga registrasi komponen wajib dilakukan saat event alpine:init.
document.addEventListener('alpine:init', () => {
    // Pre-compute JSON data in PHP
    const initialSuppliers = @json($suppliers->items());
    const initialPagination = @json($suppliers->toArray());
    const initialSearch = @json($search);
    const editRoute = "{{ route('suppliers.edit', ':id') }}";
    const destroyRoute = "{{ route('suppliers.destroy', ':id') }}";
    const indexRoute = "{{ route('suppliers.index') }}";
    const csrfToken = "{{ csrf_token() }}";

    Alpine.data('suppliersTable', () => ({
        suppliers: initialSuppliers,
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

            if (!this.suppliers || this.suppliers.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-4 py-8">
                            <div class="flex flex-col items-center justify-center gap-3 text-center">
                                <i data-lucide="warehouse" class="h-12 w-12 text-ink-300"></i>
                                <div>
                                    <p class="text-sm font-medium text-ink-900">Supplier tidak ditemukan</p>
                                    <p class="text-xs text-slate-500">Tidak ada supplier yang sesuai pencarian Anda.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
                this.$nextTick(() => window.LucideIcons?.initIcons());
                return;
            }

            const perPage = this.pagination?.per_page || this.suppliers.length;
            const offset = ((this.pagination?.current_page || 1) - 1) * perPage;

            tbody.innerHTML = this.suppliers.map((supplier, index) => `
                <tr class="hover:bg-ink-50/70 transition-colors">
                    <td class="text-center">${offset + index + 1}</td>
                    <td class="font-medium text-ink-900">${this.escapeHtml(supplier.name)}</td>
                    <td>${this.escapeHtml(supplier.phone)}</td>
                    <td>${this.escapeHtml(supplier.address || '-')}</td>
                    <td class="text-right">
                        <span class="badge badge-success">${supplier.stock_ins_count}</span>
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="${editRoute.replace(':id', supplier.id)}" class="btn btn-ghost btn-icon" aria-label="Edit ${this.escapeHtml(supplier.name)}"><i data-lucide="pencil"></i></a>
                            <form method="POST" action="${destroyRoute.replace(':id', supplier.id)}" onsubmit="return confirm('Hapus supplier ${this.escapeHtml(supplier.name)}?')">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-ghost btn-icon text-danger-600 hover:bg-danger-50" aria-label="Hapus ${this.escapeHtml(supplier.name)}"><i data-lucide="trash-2"></i></button>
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

        async fetchSuppliers() {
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
                this.suppliers = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching suppliers:', error);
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
                this.suppliers = data.data;
                this.pagination = data;
            } catch (error) {
                console.error('Error fetching suppliers:', error);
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