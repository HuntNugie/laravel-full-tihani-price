<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function entry(): RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('login');
    }

    public function dashboard(): View
    {
        $totalProducts = Product::query()->count();

        // Satu query agregasi langsung pada tabel calculations untuk menghindari penghitungan ganda relasi.
        $summary = Calculation::query()
            ->selectRaw('
                COUNT(*) as active_count,
                COALESCE(SUM(total_cost), 0) as total_modal,
                COALESCE(SUM(procurement_cost_total), 0) as total_procurement,
                COALESCE(SUM(operational_cost_total), 0) as total_operational,
                COALESCE(SUM(total_hpp), 0) as accumulated_hpp,
                COALESCE(SUM(profit_amount), 0) as total_profit
            ')
            ->first();

        $activeCalculationsCount = (int) ($summary->active_count ?? 0);
        $uncalculatedProductsCount = max(0, $totalProducts - $activeCalculationsCount);
        $progressPercent = $totalProducts > 0
            ? round(($activeCalculationsCount / $totalProducts) * 100, 1)
            : 0.0;

        $totalModal = (string) ($summary->total_modal ?? '0.00');
        $totalProcurement = (string) ($summary->total_procurement ?? '0.00');
        $totalOperational = (string) ($summary->total_operational ?? '0.00');
        $accumulatedHpp = (string) ($summary->accumulated_hpp ?? '0.00');
        $totalProfit = (string) ($summary->total_profit ?? '0.00');

        // Komposisi Biaya terhadap total pembentuk HPP (tangani total 0 tanpa division by zero)
        $compositionBase = bcadd(bcadd($totalModal, $totalProcurement, 2), $totalOperational, 2);
        $hasCostComposition = bccomp($compositionBase, '0', 2) > 0;

        $costComposition = [
            'has_data' => $hasCostComposition,
            'modal' => [
                'amount' => $totalModal,
                'percent' => $hasCostComposition ? round(((float) $totalModal / (float) $compositionBase) * 100, 1) : 0.0,
            ],
            'procurement' => [
                'amount' => $totalProcurement,
                'percent' => $hasCostComposition ? round(((float) $totalProcurement / (float) $compositionBase) * 100, 1) : 0.0,
            ],
            'operational' => [
                'amount' => $totalOperational,
                'percent' => $hasCostComposition ? round(((float) $totalOperational / (float) $compositionBase) * 100, 1) : 0.0,
            ],
        ];

        // HPP per Kategori dari perhitungan aktif
        $categoryTotals = DB::table('calculations')
            ->join('products', 'products.id', '=', 'calculations.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->select(
                'categories.id',
                'categories.name',
                DB::raw('COALESCE(SUM(calculations.total_hpp), 0) as total_hpp'),
                DB::raw('COUNT(calculations.id) as calculations_count')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_hpp')
            ->orderBy('categories.name')
            ->get();

        $maxCategoryHpp = (float) ($categoryTotals->max('total_hpp') ?? 0);

        $hppByCategory = $categoryTotals->map(function (object $row) use ($maxCategoryHpp): array {
            $hppValue = (float) $row->total_hpp;

            return [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'total_hpp' => (string) $row->total_hpp,
                'calculations_count' => (int) $row->calculations_count,
                'bar_percent' => $maxCategoryHpp > 0 ? round(($hppValue / $maxCategoryHpp) * 100, 1) : 0.0,
            ];
        })->values();

        // Perhitungan Terbaru dengan eager loading untuk mencegah N+1 query
        $recentCalculations = Calculation::query()
            ->with(['product.category', 'product.unit'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('workspace.dashboard', [
            'totalProducts' => $totalProducts,
            'activeCalculationsCount' => $activeCalculationsCount,
            'uncalculatedProductsCount' => $uncalculatedProductsCount,
            'progressPercent' => $progressPercent,
            'accumulatedHpp' => $accumulatedHpp,
            'totalProfit' => $totalProfit,
            'costComposition' => $costComposition,
            'hppByCategory' => $hppByCategory,
            'recentCalculations' => $recentCalculations,
        ]);
    }
}
