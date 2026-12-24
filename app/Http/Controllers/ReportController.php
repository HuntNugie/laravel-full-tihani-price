<?php

namespace App\Http\Controllers;

use App\Exports\CalculationReportExport;
use App\Models\Calculation;
use App\Models\Category;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $selectedCategoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        $baseQuery = $this->filteredCalculationsQuery($search, $selectedCategoryId);
        $matchingIds = (clone $baseQuery)->pluck('calculations.id')->map(fn ($id) => (int) $id)->values()->all();
        $totalMatchingCount = count($matchingIds);

        $calculations = $baseQuery
            ->orderBy('products.name')
            ->orderBy('calculations.id')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('reports.index', [
            'calculations' => $calculations,
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'totalMatchingCount' => $totalMatchingCount,
            'matchingIds' => $matchingIds,
        ]);
    }

    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $resolved = $this->resolveSelectedCalculations($request);
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        ['calculations' => $calculations, 'filterSummary' => $filterSummary] = $resolved;

        $pdf = Pdf::loadView('reports.pdf', [
            'calculations' => $calculations,
            'printedAt' => now(),
            'filterSummary' => $filterSummary,
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-perhitungan-tihani-price-'.now()->format('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $resolved = $this->resolveSelectedCalculations($request);
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        ['calculations' => $calculations] = $resolved;

        $filename = 'laporan-perhitungan-tihani-price-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new CalculationReportExport($calculations), $filename);
    }

    /**
     * @return Builder<Calculation>
     */
    private function filteredCalculationsQuery(string $search, ?int $selectedCategoryId): Builder
    {
        return Calculation::query()
            ->select('calculations.*')
            ->with(['product.category', 'product.unit'])
            ->join('products', 'products.id', '=', 'calculations.product_id')
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.code', 'like', "%{$search}%");
                });
            })
            ->when($selectedCategoryId !== null, function (Builder $builder) use ($selectedCategoryId): void {
                $builder->where('products.category_id', $selectedCategoryId);
            });
    }

    /**
     * Memvalidasi pilihan ID atau mode Pilih Semua dan selalu mengambil data ulang dari MySQL.
     *
     * @return RedirectResponse|array{calculations: Collection<int, Calculation>, filterSummary: string}
     */
    private function resolveSelectedCalculations(Request $request): RedirectResponse|array
    {
        $validated = $request->validate([
            'selection_mode' => ['nullable', 'string', Rule::in(['selected', 'all'])],
            'selected_ids' => ['nullable', 'array'],
            'selected_ids.*' => ['integer', 'min:1'],
            'excluded_ids' => ['nullable', 'array'],
            'excluded_ids.*' => ['integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:180'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ], [
            'selection_mode.in' => 'Mode pemilihan data laporan tidak valid.',
            'selected_ids.*.integer' => 'ID data perhitungan yang dipilih tidak valid.',
            'excluded_ids.*.integer' => 'ID pengecualian data perhitungan tidak valid.',
            'category_id.exists' => 'Kategori filter yang dipilih tidak valid.',
        ]);

        $mode = $validated['selection_mode'] ?? 'selected';
        $search = trim((string) ($validated['q'] ?? ''));
        $selectedCategoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;

        if ($mode === 'all') {
            $excludedIds = array_values(array_unique(array_map('intval', $validated['excluded_ids'] ?? [])));

            $calculations = $this->filteredCalculationsQuery($search, $selectedCategoryId)
                ->when($excludedIds !== [], fn (Builder $q) => $q->whereNotIn('calculations.id', $excludedIds))
                ->orderBy('products.name')
                ->orderBy('calculations.id')
                ->get();

            if ($calculations->isEmpty()) {
                return redirect()
                    ->route('reports.index', array_filter(['q' => $search ?: null, 'category_id' => $selectedCategoryId]))
                    ->with('error', 'Tidak ada data perhitungan aktif yang tersedia untuk diekspor.');
            }
        } else {
            $selectedIds = array_values(array_unique(array_map('intval', $validated['selected_ids'] ?? [])));

            if ($selectedIds === []) {
                return redirect()
                    ->route('reports.index', array_filter(['q' => $search ?: null, 'category_id' => $selectedCategoryId]))
                    ->with('error', 'Pilih minimal satu data perhitungan terlebih dahulu sebelum mengekspor laporan.');
            }

            $calculations = Calculation::query()
                ->select('calculations.*')
                ->with(['product.category', 'product.unit'])
                ->join('products', 'products.id', '=', 'calculations.product_id')
                ->whereIn('calculations.id', $selectedIds)
                ->orderBy('products.name')
                ->orderBy('calculations.id')
                ->get();

            // Tolak bila ada ID tidak valid atau record sudah dihapus sehingga jumlah tidak cocok
            if ($calculations->count() !== count($selectedIds)) {
                return redirect()
                    ->route('reports.index', array_filter(['q' => $search ?: null, 'category_id' => $selectedCategoryId]))
                    ->with('error', 'Sebagian data perhitungan yang dipilih tidak ditemukan atau telah dihapus. Muat ulang pilihan Anda.');
            }
        }

        $filterParts = [];
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }
        if ($selectedCategoryId !== null) {
            $categoryName = Category::query()->whereKey($selectedCategoryId)->value('name');
            if ($categoryName) {
                $filterParts[] = "Kategori: {$categoryName}";
            }
        }
        if ($mode === 'all') {
            $filterParts[] = 'Cakupan: Pilih Semua';
        } else {
            $filterParts[] = 'Cakupan: Data Terpilih';
        }

        return [
            'calculations' => $calculations,
            'filterSummary' => implode(' · ', $filterParts),
        ];
    }
}
