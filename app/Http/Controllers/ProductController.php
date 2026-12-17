<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = $request->get('search', '');

        $products = Product::with(['category', 'supplier'])
            ->when($search, fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($products);
        }

        return view('products.index', [
            'products' => $products,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'units' => Product::UNITS,
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['stock'] = $data['stock'] ?? 0;

        $product = Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', "Data produk {$product->name} berhasil ditambahkan!");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'units' => Product::UNITS,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', "Data produk {$product->name} berhasil diperbarui!");
    }

    /**
     * Nonaktifkan produk (soft): produk yang punya riwayat transaksi tidak
     * boleh dihapus permanen, cukup di-set is_active = false.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);

        return redirect()
            ->route('products.index')
            ->with('success', "Data produk {$product->name} berhasil dihapus dari sistem!");
    }

    public function activate(Product $product): RedirectResponse
    {
        $product->update(['is_active' => true]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk diaktifkan kembali.');
    }
}
