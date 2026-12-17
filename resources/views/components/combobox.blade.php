@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => '-- Pilih --',
    'help' => null,
    'required' => false,
    'id' => null,
])

@php
    $id = $id ?: $name;

    if ($options instanceof \Illuminate\Support\Collection) {
        $options = $options->mapWithKeys(fn ($item) => [$item->id => $item->name])->all();
    }

    $selectedValue = (string) old($name, $value ?? '');
@endphp

<div class="min-w-0" x-data="selectFilter(@js($options), @js($selectedValue))">
    <label for="{{ $id }}" class="label">{{ $label }}</label>

    <div class="relative mb-2">
        <i data-lucide="search"
            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        <input type="text" x-model="q" autocomplete="off" aria-label="Cari {{ strtolower($label) }}"
            placeholder="Cari {{ strtolower($label) }}..." class="input pl-9">
    </div>

    <select name="{{ $name }}" id="{{ $id }}" class="input" @change="selected = String($event.target.value); q = ''"
        @if ($required) required @endif>
        <option value="">{{ $placeholder }}</option>
        <template x-for="opt in filtered" :key="opt.value">
            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === selected"></option>
        </template>
    </select>

    @if ($help)
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500 sm:text-sm">{{ $help }}</p>
    @endif
    @error($name)
        <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
    @enderror
</div>
