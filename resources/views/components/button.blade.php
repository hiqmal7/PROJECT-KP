@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
])

@php
    $classes = 'btn btn-' . $variant;

    if ($size === 'sm') {
        $classes .= ' btn-sm';
    } elseif ($size === 'lg') {
        $classes .= ' btn-lg';
    } elseif ($size === 'icon') {
        $classes .= ' btn-icon';
    }
@endphp

@if ($href)
    <a {{ $attributes->merge(['href' => $href, 'class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}"></i>
        @endif
        @if (!$slot->isEmpty())
            <span>{{ $slot }}</span>
        @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => $type, 'class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}"></i>
        @endif
        @if (!$slot->isEmpty())
            <span>{{ $slot }}</span>
        @endif
    </button>
@endif