<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $units = Unit::query()
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('symbol', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('master.units.index', [
            'units' => $units,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('master.units.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'symbol' => ($symbol = trim((string) $request->input('symbol', ''))) !== '' ? $symbol : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('units', 'name')],
            'symbol' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.max' => 'Nama satuan maksimal 60 karakter.',
            'name.unique' => 'Nama satuan sudah terdaftar.',
            'symbol.max' => 'Simbol satuan maksimal 20 karakter.',
        ]);

        Unit::query()->create($validated);

        return redirect()
            ->route('master.units.index')
            ->with('success', 'Satuan produk berhasil ditambahkan.');
    }

    public function edit(Unit $unit): View
    {
        return view('master.units.edit', [
            'unit' => $unit,
        ]);
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'symbol' => ($symbol = trim((string) $request->input('symbol', ''))) !== '' ? $symbol : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('units', 'name')->ignore($unit->id)],
            'symbol' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.max' => 'Nama satuan maksimal 60 karakter.',
            'name.unique' => 'Nama satuan sudah terdaftar.',
            'symbol.max' => 'Simbol satuan maksimal 20 karakter.',
        ]);

        $unit->update($validated);

        return redirect()
            ->route('master.units.index')
            ->with('success', 'Satuan produk berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->products()->exists()) {
            return redirect()
                ->route('master.units.index')
                ->with('error', "Satuan \"{$unit->name}\" tidak dapat dihapus karena masih digunakan oleh produk.");
        }

        try {
            $unit->delete();
        } catch (QueryException) {
            return redirect()
                ->route('master.units.index')
                ->with('error', "Satuan \"{$unit->name}\" tidak dapat dihapus karena masih memiliki relasi data.");
        }

        return redirect()
            ->route('master.units.index')
            ->with('success', 'Satuan produk berhasil dihapus.');
    }
}
