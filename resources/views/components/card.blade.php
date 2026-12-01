@props([
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 px-5 py-4">
            <div>
                <h3 class="text-sm sm:text-base font-semibold text-slate-800">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</div>