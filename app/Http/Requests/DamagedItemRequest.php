<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DamagedItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                Rule::exists('products', 'id')->where('is_active', 1),
            ],
            'type' => ['required', Rule::in([
                StockMovementType::Rusak->value,
                StockMovementType::Hilang->value,
            ])],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk tidak ditemukan atau sudah nonaktif.',
            'type.required' => 'Jenis wajib dipilih.',
            'type.in' => 'Jenis barang harus rusak atau hilang.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah minimal 1.',
            'notes.required' => 'Keterangan wajib diisi.',
            'notes.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
