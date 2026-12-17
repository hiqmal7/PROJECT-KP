@props([
    'title' => null,
    'subtitle' => null,
    'breadcrumb' => null,
])

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        @if ($breadcrumb)
            <nav class="mb-2 flex flex-wrap items-center gap-1.5 text-xs" aria-label="Breadcrumb">
                @foreach ($breadcrumb as $crumb)
                    @if (! empty($crumb['href']))
                        <a href="{{ $crumb['href'] }}"
                            class="font-medium text-slate-500 transition hover:text-accent-600">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-slate-900" aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                    @unless ($loop->last)
                        <i data-lucide="chevron-right" class="h-3.5 w-3.5 text-slate-400"></i>
                    @endunless
                @endforeach
            </nav>
        @endif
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