<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::withCount('stockIns')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Data supplier {$supplier->name} berhasil ditambahkan!");
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Data supplier {$supplier->name} berhasil diperbarui!");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->stockIns()->exists() || $supplier->products()->exists()) {
            return back()->with('error', 'Supplier masih dipakai oleh produk atau riwayat barang masuk dan tidak dapat dihapus.');
        }

        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Data supplier {$supplier->name} berhasil dihapus dari sistem!");
    }
}
