<?php

namespace App\Http\Requests;

use App\Enums\DeliveryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'bon'])],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'delivery_type' => ['required', Rule::enum(DeliveryType::class)],
            'picked_up' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('is_active', 1)],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'recipient_name' => ['nullable', 'required_if:delivery_type,dikirim', 'string', 'max:150'],
            'delivery_address' => ['nullable', 'required_if:delivery_type,dikirim', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'items.required' => 'Minimal satu produk dipilih.',
            'items.min' => 'Minimal satu produk dipilih.',
            'items.*.quantity.min' => 'Jumlah harus lebih dari 0.',
            'recipient_name.required' => 'Nama penerima wajib diisi untuk pengiriman.',
            'delivery_address.required' => 'Alamat pengiriman wajib diisi.',
        ];
    }
}
