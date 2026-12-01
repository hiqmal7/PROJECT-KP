@props(['variant' => 'neutral', 'dot' => false])

<span {{ $attributes->merge(['class' => 'badge badge-' . $variant]) }}>
    @if ($dot)
        <span class="badge-dot"></span>
    @endif
    {{ $slot }}
</span>