@props([
    'title',
    'icon' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    <div class="flex items-start gap-3 border-b border-ink-100 bg-ink-50/50 px-5 py-4">
        @if ($icon)
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-accent-100 text-accent-700">
                <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
            </span>
        @endif
        <div class="min-w-0">
            <h3 class="text-sm font-semibold text-ink-900 sm:text-base">{{ $title }}</h3>
            @if ($description)
                <p class="mt-0.5 text-xs leading-relaxed text-slate-500 sm:text-sm">{{ $description }}</p>
            @endif
        </div>
    </div>
    <div class="p-5">
        {{ $slot }}
    </div>
</div>
