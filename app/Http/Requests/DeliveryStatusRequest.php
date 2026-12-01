<?php

namespace App\Http\Requests;

use App\Enums\DeliveryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $delivery = $this->route('delivery');
        $isPending = $delivery !== null && $delivery->status === DeliveryStatus::Pending;
        $target = $this->input('status');

        return [
            'status' => ['required', Rule::enum(DeliveryStatus::class)],
            // Nama driver hanya boleh diisi saat masih pending (menuju diproses).
            'driver_name' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf($isPending && ! filled($delivery?->driver_name) && $target === DeliveryStatus::Diproses->value),
                // Setelah pending, kirim driver_name = invalid (dicegah tertimpa).
                Rule::prohibitedIf(! $isPending && $this->filled('driver_name')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status wajib dipilih.',
            'driver_name.required' => 'Nama driver wajib diisi saat pengiriman diproses.',
            'driver_name.prohibited' => 'Nama driver tidak dapat diubah setelah pengiriman diproses.',
        ];
    }
}
