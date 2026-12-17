@props([
    'title' => null,
    'subtitle' => null,
    'headers' => [],
    'rows' => [],
    'emptyMessage' => 'Tidak ada data.',
    'emptyIcon' => 'database',
    'pagination' => null,
    'showInfo' => true,
    'stickyHeader' => true,
    'printable' => true,
    'class' => '',
])

@if ($title)
    <div class="mb-4">
        <h3 class="text-sm sm:text-base font-semibold text-slate-800">{{ $title }}</h3>
        @if ($subtitle)
            <p class="mt-0.5 text-xs sm:text-sm text-slate-500 leading-relaxed">{{ $subtitle }}</p>
        @endif
    </div>
@endif

<div class="table-wrap {{ $class }} {{ $stickyHeader ? 'table-wrap-sticky' : '' }} {{ $printable ? 'table-print-wrap' : '' }}">
    <table class="table">
        <thead class="{{ $stickyHeader ? 'sticky top-0 z-10' : '' }}">
            <tr>
                @foreach ($headers as $header)
                    <th class="{{ $header['class'] ?? '' }} {{ ($header['align'] ?? '') ? 'text-' . $header['align'] : '' }}">
                        {{ $header['label'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="{{ $row['class'] ?? '' }}">
                    @foreach ($headers as $index => $header)
                        <td class="{{ $header['class'] ?? '' }} {{ ($header['align'] ?? '') ? 'text-' . $header['align'] : '' }}">
                            {{ $row[$header['key']] ?? '' }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="px-4 py-8">
                        <x-empty-state icon="{{ $emptyIcon }}" title="{{ $emptyMessage }}" />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($showInfo && $pagination)
    <x-pagination :paginator="$pagination" />
@endif