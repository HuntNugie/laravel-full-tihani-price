<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $selectedCategoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        $products = Product::query()
            ->with(['category', 'unit'])
            ->withExists('calculation')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($selectedCategoryId !== null, function ($query) use ($selectedCategoryId): void {
                $query->where('category_id', $selectedCategoryId);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('master.products.index', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
        ]);
    }

    public function create(): View
    {
        return view('master.products.create', [
            'nextCodePreview' => Product::generateNextCode(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 180 karakter.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'category_id.exists' => 'Kategori produk yang dipilih tidak valid.',
            'unit_id.required' => 'Satuan produk wajib dipilih.',
            'unit_id.exists' => 'Satuan produk yang dipilih tidak valid.',
        ]);

        $createdProduct = null;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $createdProduct = DB::transaction(function () use ($validated): Product {
                    return Product::query()->create([
                        'code' => Product::generateNextCode(),
                        'name' => $validated['name'],
                        'category_id' => $validated['category_id'],
                        'unit_id' => $validated['unit_id'],
                    ]);
                });

                break;
            } catch (QueryException $e) {
                $isUniqueViolation = ($e->errorInfo[0] ?? null) === '23000'
                    && in_array((int) ($e->errorInfo[1] ?? 0), [1062, 19], true);

                if (! $isUniqueViolation || $attempt === 2) {
                    throw $e;
                }
            }
        }

        return redirect()
            ->route('master.products.index')
            ->with('success', "Produk berhasil ditambahkan dengan kode otomatis {$createdProduct->code}.");
    }

    public function edit(Product $product): View
    {
        $product->loadExists('calculation');

        return view('master.products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 180 karakter.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'category_id.exists' => 'Kategori produk yang dipilih tidak valid.',
            'unit_id.required' => 'Satuan produk wajib dipilih.',
            'unit_id.exists' => 'Satuan produk yang dipilih tidak valid.',
        ]);

        // Pertahankan kode otomatis existing (atau generate bila record lama belum memiliki kode);
        // hanya memperbarui identitas master Produk tanpa mengubah hasil perhitungan aktif.
        $updatePayload = $validated;
        if (! $product->code) {
            $updatePayload['code'] = Product::generateNextCode();
        }

        $product->update($updatePayload);

        return redirect()
            ->route('master.products.index')
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->calculation()->exists()) {
            return redirect()
                ->route('master.products.index')
                ->with('error', "Produk \"{$product->name}\" tidak dapat dihapus karena masih memiliki perhitungan aktif.");
        }

        try {
            $product->delete();
        } catch (QueryException) {
            return redirect()
                ->route('master.products.index')
                ->with('error', "Produk \"{$product->name}\" tidak dapat dihapus karena masih memiliki relasi perhitungan aktif.");
        }

        return redirect()
            ->route('master.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}
