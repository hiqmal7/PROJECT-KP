@props([
    'icon' => 'package',
    'title' => 'Belum ada data',
    'message' => null,
])

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-ink-100 text-[22px] text-ink-400">
        <i data-lucide="{{ $icon }}"></i>
    </div>
    <p class="text-sm font-semibold text-ink-800">{{ $title }}</p>
    @if ($message)
        <p class="mt-1 max-w-sm text-xs sm:text-sm leading-relaxed text-slate-500">{{ $message }}</p>
    @endif
    @if (!$slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>