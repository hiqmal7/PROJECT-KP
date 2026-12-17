@php
    $printedBy = auth()->user()?->name ?? '-';
@endphp

<div class="mb-6 hidden text-center print:block">
    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-900 text-[22px] text-white">
        <i data-lucide="hard-hat"></i>
    </div>
    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">KAS-SAWARGI</h1>
    <p class="text-sm font-semibold text-ink-800">Toko Bangunan Sawargi Jaya</p>
    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Jl. Raya Sawargi No. 1, Jawa Barat — Telp: 0812-3456-7890</p>
</div>

<hr class="mb-4 hidden border-t-2 border-ink-800 print:block">

<div class="mb-6 text-center">
    <h2 class="text-lg sm:text-xl font-semibold underline text-slate-900">{{ $title }}</h2>
    @if (! empty($period))
        <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Periode: {{ $period }}</p>
    @endif
</div>