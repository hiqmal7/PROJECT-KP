@props([
    'items' => [],
])

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    @foreach ($items as $item)
        <div class="rounded-xl border {{ $item['border'] ?? 'border-ink-200' }} bg-{{ $item['bg'] ?? 'surface' }} p-5">
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $item['label'] }}</p>
            <p class="kpi-value {{ $item['value_class'] ?? 'text-ink-900' }}">
                {{ $item['prefix'] ?? '' }}{{ $item['value'] }}{{ $item['suffix'] ?? '' }}
            </p>
        </div>
    @endforeach
</div>