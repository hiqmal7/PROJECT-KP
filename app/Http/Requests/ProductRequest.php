<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Dipakai untuk store dan update.
     * Pada update, rule unique mengecualikan produk yang sedang diedit
     * agar menamai ulang produk dengan nama yang sama tidak ditolak.
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('products', 'name')->ignore($this->route('product')),
            ],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'safety_stock_limit' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['sometimes', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', Rule::in(Product::UNITS)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'name.unique' => 'Nama produk sudah digunakan.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak valid.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak valid.',
            'price.min' => 'Harga tidak boleh negatif.',
            'unit.in' => 'Satuan tidak dikenali.',
        ];
    }
}
