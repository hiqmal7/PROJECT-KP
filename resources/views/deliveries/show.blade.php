@extends('layouts.app')

@section('title', 'Detail Pengiriman')

@section('content')
    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
        ];
        $nextLabels = [
            'diproses' => 'Proses Pengiriman',
            'dikirim' => 'Tandai Dikirim',
            'selesai' => 'Tandai Selesai',
        ];
        $statusVariants = [
            'pending' => 'neutral',
            'diproses' => 'info',
            'dikirim' => 'warning',
            'selesai' => 'success',
        ];
        $stepIcons = [
            'pending' => 'clock',
            'diproses' => 'package',
            'dikirim' => 'truck',
            'selesai' => 'flag',
        ];
        $stepOrder = array_keys($statusLabels);
        $currentIndex = array_search($delivery->status->value, $stepOrder, true);
        $canEditDriver = $delivery->status->value === 'pending' && ! $delivery->driver_name;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Detail Pengiriman</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Status pengiriman dan rincian pesanan.</p>
        </div>
        <x-button :href="route('deliveries.index')" variant="outline">Kembali</x-button>
    </div>

    <x-card title="Alur Pengiriman" class="mb-6">
        <ol class="flex flex-col gap-0 sm:flex-row sm:items-center">
            @foreach ($stepOrder as $i => $status)
                @php
                    $isDone = $i < $currentIndex;
                    $isCurrent = $i === $currentIndex;
                @endphp
                <li class="flex flex-1 items-center">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[15px] ring-2 ring-offset-2
                            {{ $isCurrent ? 'bg-accent-600 text-white ring-accent-600/30' : ($isDone ? 'bg-success-500 text-white ring-success-500/25' : 'bg-ink-100 text-ink-400 ring-ink-200') }}">
                        <i data-lucide="{{ $isDone ? 'check' : $stepIcons[$status] }}"></i>
                    </span>
                    <span class="ml-3 leading-tight">
                        <span class="block text-sm font-medium {{ $isCurrent ? 'text-accent-700' : ($isDone ? 'text-ink-900' : 'text-ink-400') }}">
                            {{ $statusLabels[$status] }}
                        </span>
                        <span class="block text-[11px] text-ink-400">
                            @if ($isCurrent)
                                Status saat ini
                            @elseif ($isDone)
                                Selesai
                            @else
                                Berikutnya
                            @endif
                        </span>
                    </span>
                    @unless ($loop->last)
                        <span class="mx-4 hidden h-0.5 flex-1 rounded bg-ink-200 sm:block {{ $i < $currentIndex ? 'bg-success-300' : '' }}"></span>
                    @endunless
                </li>
            @endforeach
        </ol>
    </x-card>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">No. Invoice</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $delivery->transaction->invoice_number }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Status</p>
            <p class="mt-1">
                <x-badge :variant="$statusVariants[$delivery->status->value] ?? 'neutral'" :dot="true">
                    {{ $statusLabels[$delivery->status->value] ?? $delivery->status->value }}
                </x-badge>
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Kasir</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $delivery->transaction->user->name }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Penerima</p>
            <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $delivery->recipient_name }}</p>
        </div>
        @if ($delivery->driver_name)
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Driver</p>
                <p class="mt-1 truncate text-sm font-semibold text-ink-900">{{ $delivery->driver_name }}</p>
            </div>
        @else
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Driver</p>
                <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">Belum ditugaskan</p>
            </div>
        @endif
        <div class="card p-4 lg:col-span-5">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Alamat Pengiriman</p>
            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $delivery->delivery_address }}</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-right">Harga (Rp)</th>
                    <th class="text-right">Subtotal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($delivery->transaction->details as $detail)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $detail->product->name }}</td>
                        <td class="text-right">{{ $detail->quantity }}</td>
                        <td class="text-right">{{ number_format($detail->price, 0, ',', '.') }}</td>
                        <td class="text-right font-semibold">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="package" title="Tidak ada item" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right font-semibold">Total</td>
                    <td class="text-right font-bold">Rp {{ number_format($delivery->transaction->total_price, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if (auth()->user()->isPramuniaga() && $delivery->status->value !== 'selesai')
        <div class="mt-6 card p-5">
            <h2 class="mb-4 text-sm sm:text-base font-semibold text-slate-800">Perbarui Status</h2>
            <div class="space-y-3">
                @foreach (\App\Enums\DeliveryStatus::cases() as $next)
                    @if ($delivery->status->canTransitionTo($next))
                        <form method="POST" action="{{ route('deliveries.update-status', $delivery) }}"
                            class="flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="status" value="{{ $next->value }}">

                            @if (in_array($next->value, ['diproses', 'dikirim'], true))
                                @if ($canEditDriver && $next->value === 'diproses')
                                    <div class="min-w-[220px] flex-1">
                                        <label for="driver-{{ $next->value }}" class="label">Nama Driver</label>
                                        <input type="text" name="driver_name" id="driver-{{ $next->value }}" required
                                            value="{{ old('driver_name', $delivery->driver_name ?? '') }}" class="input"
                                            placeholder="Nama sopir pengiriman">
                                    </div>
                                @else
                                    <div class="min-w-[220px] flex-1">
                                        <span class="label">Nama Driver</span>
                                        <p class="rounded-lg border border-ink-200 bg-ink-50 px-3 py-2.5 text-sm font-medium text-ink-700">
                                            {{ $delivery->driver_name ?: 'Belum ditugaskan' }}
                                            <span class="ml-1 text-xs font-normal text-ink-400">(terkunci)</span>
                                        </p>
                                    </div>
                                @endif
                            @endif

                            <x-button type="submit" variant="accent" icon="truck">
                                {{ $nextLabels[$next->value] ?? ucfirst($next->value) }}
                            </x-button>
                        </form>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
@endsection