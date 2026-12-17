@props([
    'title' => 'Filter',
    'action' => '',
    'method' => 'GET',
    'showReset' => true,
    'resetUrl' => '',
])

<form method="{{ $method }}" action="{{ $action }}" class="flex flex-wrap items-end gap-3">
    {{ $slot }}

    @if ($showReset && $resetUrl)
        <a href="{{ $resetUrl }}" class="btn btn-outline btn-sm" title="Reset filter">
            <i data-lucide="rotate-ccw"></i>
            <span>Reset</span>
        </a>
    @endif

    <x-button type="submit" icon="filter" class="whitespace-nowrap">
        Filter
    </x-button>
</form>