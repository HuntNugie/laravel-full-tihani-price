<?php

namespace App\Http\Controllers;

use App\Models\CostComponent;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CostComponentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));

        $costComponents = CostComponent::query()
            ->withCount('calculationDetails')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(in_array($type, CostComponent::TYPES, true), function ($query) use ($type): void {
                $query->where('type', $type);
            })
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('master.cost-components.index', [
            'costComponents' => $costComponents,
            'search' => $search,
            'selectedType' => $type,
            'typeLabels' => CostComponent::typeLabels(),
        ]);
    }

    public function create(): View
    {
        return view('master.cost-components.create', [
            'typeLabels' => CostComponent::typeLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'type' => trim((string) $request->input('type', '')),
            'description' => ($desc = trim((string) $request->input('description', ''))) !== '' ? $desc : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('cost_components', 'name')],
            'type' => ['required', 'string', Rule::in(CostComponent::TYPES)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama komponen biaya wajib diisi.',
            'name.max' => 'Nama komponen biaya maksimal 120 karakter.',
            'name.unique' => 'Nama komponen biaya sudah terdaftar.',
            'type.required' => 'Jenis komponen biaya wajib dipilih.',
            'type.in' => 'Jenis komponen biaya tidak valid.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        CostComponent::query()->create($validated);

        return redirect()
            ->route('master.cost-components.index')
            ->with('success', 'Komponen biaya berhasil ditambahkan.');
    }

    public function edit(CostComponent $costComponent): View
    {
        return view('master.cost-components.edit', [
            'costComponent' => $costComponent,
            'typeLabels' => CostComponent::typeLabels(),
        ]);
    }

    public function update(Request $request, CostComponent $costComponent): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'type' => trim((string) $request->input('type', '')),
            'description' => ($desc = trim((string) $request->input('description', ''))) !== '' ? $desc : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('cost_components', 'name')->ignore($costComponent->id)],
            'type' => ['required', 'string', Rule::in(CostComponent::TYPES)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama komponen biaya wajib diisi.',
            'name.max' => 'Nama komponen biaya maksimal 120 karakter.',
            'name.unique' => 'Nama komponen biaya sudah terdaftar.',
            'type.required' => 'Jenis komponen biaya wajib dipilih.',
            'type.in' => 'Jenis komponen biaya tidak valid.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        $costComponent->update($validated);

        return redirect()
            ->route('master.cost-components.index')
            ->with('success', 'Komponen biaya berhasil diperbarui.');
    }

    public function destroy(CostComponent $costComponent): RedirectResponse
    {
        if ($costComponent->calculationDetails()->exists()) {
            return redirect()
                ->route('master.cost-components.index')
                ->with('error', "Komponen biaya \"{$costComponent->name}\" tidak dapat dihapus karena masih digunakan pada rincian perhitungan.");
        }

        try {
            $costComponent->delete();
        } catch (QueryException) {
            return redirect()
                ->route('master.cost-components.index')
                ->with('error', "Komponen biaya \"{$costComponent->name}\" tidak dapat dihapus karena masih memiliki relasi data.");
        }

        return redirect()
            ->route('master.cost-components.index')
            ->with('success', 'Komponen biaya berhasil dihapus.');
    }
}
