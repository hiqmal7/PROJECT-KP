@props([
    'id' => 'modal',
    'title' => null,
    'maxWidth' => 'md',
])

@php
    $sizes = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        'full' => 'max-w-full',
    ];
    $panel = $sizes[$maxWidth] ?? 'max-w-md';
@endphp

<div id="{{ $id }}" class="modal-overlay modal-hidden" data-modal role="dialog" aria-modal="true"
    aria-labelledby="{{ $id }}-title">
    <div class="modal-panel {{ $panel }}">
        @if ($title)
            <div class="flex items-center justify-between border-b border-ink-100 px-5 py-4">
                <h3 id="{{ $id }}-title" class="text-sm sm:text-base font-semibold text-slate-800">{{ $title }}</h3>
                <button type="button" class="text-ink-400 transition-colors hover:text-ink-700" data-modal-close
                    data-target="{{ $id }}" aria-label="Tutup">
                    <i data-lucide="x"></i>
                </button>
            </div>
        @endif
        <div class="overflow-y-auto p-5">{{ $slot }}</div>
        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2 border-t border-ink-100 px-5 py-4">{{ $footer }}</div>
        @endisset
    </div>
</div>