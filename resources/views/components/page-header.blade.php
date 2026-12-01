@props([
    'title' => null,
    'subtitle' => null,
])

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        @if ($title)
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        @endif
        @if ($subtitle)
            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">{{ $subtitle }}</p>
        @endif
        @if (!$slot->isEmpty())
            <div class="mt-3">{{ $slot }}</div>
        @endif
    </div>
    <div class="flex shrink-0 items-center gap-2">
        {{ $actions ?? '' }}
    </div>
</div>