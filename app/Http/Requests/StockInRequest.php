<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StockInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'items.required' => 'Minimal ada satu barang masuk.',
            'items.min' => 'Minimal ada satu barang masuk.',
            'items.*.product_id.required' => 'Produk wajib dipilih.',
            'items.*.product_id.exists' => 'Produk tidak ditemukan atau sudah nonaktif.',
            'items.*.quantity.min' => 'Jumlah harus lebih dari 0.',
        ];
    }

    /**
     * Pastikan setiap produk benar-benar berasal dari supplier yang dipilih.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('supplier_id')) {
                return;
            }

            $supplierId = $this->input('supplier_id');
            $items = $this->input('items');

            if (! is_scalar($supplierId) || $supplierId === '' || ! is_array($items)) {
                return;
            }

            $productIds = collect($items)
                ->filter(fn ($item) => is_array($item))
                ->pluck('product_id')
                ->filter(fn ($productId) => is_scalar($productId) && $productId !== '')
                ->unique()
                ->all();

            $supplierByProduct = Product::query()
                ->whereIn('id', $productIds)
                ->pluck('supplier_id', 'id');

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $productId = $item['product_id'] ?? null;

                if (! is_scalar($productId) || $productId === '' || ! $supplierByProduct->has($productId)) {
                    continue;
                }

                if ((string) $supplierByProduct->get($productId) !== (string) $supplierId) {
                    $validator->errors()->add(
                        "items.{$index}.product_id",
                        'Produk yang dipilih tidak valid untuk supplier ini.',
                    );
                }
            }
        });
    }
}
