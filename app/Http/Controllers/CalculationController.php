<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalculationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $selectedCategoryId = is_numeric($categoryId) ? (int) $categoryId : null;
        $sort = (string) $request->query('sort', 'latest');

        $query = Calculation::query()
            ->select('calculations.*')
            ->with(['product.category', 'product.unit'])
            ->join('products', 'products.id', '=', 'calculations.product_id')
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($subQuery) use ($search): void {
                    $subQuery->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.code', 'like', "%{$search}%");
                });
            })
            ->when($selectedCategoryId !== null, function ($builder) use ($selectedCategoryId): void {
                $builder->where('products.category_id', $selectedCategoryId);
            });

        match ($sort) {
            'name_asc' => $query->orderBy('products.name'),
            'hpp_desc' => $query->orderByDesc('calculations.total_hpp'),
            'hpp_asc' => $query->orderBy('calculations.total_hpp'),
            'price_desc' => $query->orderByDesc('calculations.base_selling_price'),
            default => $query->orderByDesc('calculations.updated_at')->orderByDesc('calculations.id'),
        };

        $calculations = $query->paginate(10)->withQueryString();
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('calculations.index', [
            'calculations' => $calculations,
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedSort' => $sort,
        ]);
    }

    public function create(): View
    {
        $availableProducts = Product::query()
            ->with(['category', 'unit'])
            ->whereDoesntHave('calculation')
            ->orderBy('name')
            ->get();

        $procurementComponents = CostComponent::query()
            ->where('type', CostComponent::TYPE_PROCUREMENT)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $operationalComponents = CostComponent::query()
            ->where('type', CostComponent::TYPE_OPERATIONAL)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('calculations.create', [
            'availableProducts' => $availableProducts,
            'procurementComponents' => $procurementComponents,
            'operationalComponents' => $operationalComponents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateCalculationPayload($request, null);
        $computed = $this->computePricing($payload);

        try {
            $calculation = DB::transaction(function () use ($payload, $computed): Calculation {
                $calculation = Calculation::query()->create([
                    'product_id' => $payload['product_id'],
                    'quantity' => $computed['quantity'],
                    'unit_cost' => $computed['unit_cost'],
                    'total_cost' => $computed['total_cost'],
                    'procurement_cost_total' => $computed['procurement_cost_total'],
                    'operational_cost_total' => $computed['operational_cost_total'],
                    'total_hpp' => $computed['total_hpp'],
                    'hpp_per_unit' => $computed['hpp_per_unit'],
                    'profit_margin_percent' => $computed['profit_margin_percent'],
                    'profit_amount' => $computed['profit_amount'],
                    'base_selling_price' => $computed['base_selling_price'],
                    'base_selling_price_per_unit' => $computed['base_selling_price_per_unit'],
                    'tax_status' => $computed['tax']['tax_status'],
                    'tax_base_amount' => $computed['tax']['tax_base_amount'],
                    'tax_estimation_amount' => $computed['tax']['tax_estimation_amount'],
                    'simulated_selling_price' => $computed['tax']['simulated_selling_price'],
                    'simulated_selling_price_per_unit' => $computed['tax']['simulated_selling_price_per_unit'],
                    'notes' => $payload['notes'],
                ]);

                if ($computed['detail_rows'] !== []) {
                    $calculation->details()->createMany($computed['detail_rows']);
                }

                $calculation->syncTaxSimulation($computed['tax']);

                return $calculation;
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'product_id' => 'Produk ini sudah memiliki perhitungan aktif. Gunakan fitur Edit / Hitung Ulang.',
                    ]);
            }

            throw $e;
        }

        return redirect()
            ->route('calculations.show', $calculation)
            ->with('success', 'Perhitungan HPP, harga jual dasar, dan simulasi estimasi PPN berhasil disimpan.');
    }

    public function show(Calculation $calculation): View
    {
        $calculation->load([
            'product.category',
            'product.unit',
            'details.costComponent',
            'taxes',
        ]);

        $procurementDetails = $calculation->details
            ->filter(fn ($detail) => $detail->costComponent?->type === CostComponent::TYPE_PROCUREMENT)
            ->values();

        $operationalDetails = $calculation->details
            ->filter(fn ($detail) => $detail->costComponent?->type === CostComponent::TYPE_OPERATIONAL)
            ->values();

        return view('calculations.show', [
            'calculation' => $calculation,
            'procurementDetails' => $procurementDetails,
            'operationalDetails' => $operationalDetails,
        ]);
    }

    public function edit(Calculation $calculation): View
    {
        $calculation->load([
            'product.category',
            'product.unit',
            'details.costComponent',
        ]);

        $procurementComponents = CostComponent::query()
            ->where('type', CostComponent::TYPE_PROCUREMENT)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $operationalComponents = CostComponent::query()
            ->where('type', CostComponent::TYPE_OPERATIONAL)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $existingProcurementRows = $calculation->details
            ->filter(fn ($detail) => $detail->costComponent?->type === CostComponent::TYPE_PROCUREMENT)
            ->map(fn ($detail) => [
                'cost_component_id' => (string) $detail->cost_component_id,
                'amount' => (string) $detail->amount,
                'notes' => (string) ($detail->notes ?? ''),
            ])
            ->values()
            ->all();

        $existingOperationalRows = $calculation->details
            ->filter(fn ($detail) => $detail->costComponent?->type === CostComponent::TYPE_OPERATIONAL)
            ->map(fn ($detail) => [
                'cost_component_id' => (string) $detail->cost_component_id,
                'amount' => (string) $detail->amount,
                'notes' => (string) ($detail->notes ?? ''),
            ])
            ->values()
            ->all();

        return view('calculations.edit', [
            'calculation' => $calculation,
            'procurementComponents' => $procurementComponents,
            'operationalComponents' => $operationalComponents,
            'existingProcurementRows' => $existingProcurementRows,
            'existingOperationalRows' => $existingOperationalRows,
        ]);
    }

    public function update(Request $request, Calculation $calculation): RedirectResponse
    {
        $payload = $this->validateCalculationPayload($request, $calculation);
        $computed = $this->computePricing($payload);

        DB::transaction(function () use ($calculation, $payload, $computed): void {
            // Perbarui record aktif yang sama tanpa membuat duplikasi / riwayat versi dan tanpa mengubah Master Produk.
            $calculation->update([
                'quantity' => $computed['quantity'],
                'unit_cost' => $computed['unit_cost'],
                'total_cost' => $computed['total_cost'],
                'procurement_cost_total' => $computed['procurement_cost_total'],
                'operational_cost_total' => $computed['operational_cost_total'],
                'total_hpp' => $computed['total_hpp'],
                'hpp_per_unit' => $computed['hpp_per_unit'],
                'profit_margin_percent' => $computed['profit_margin_percent'],
                'profit_amount' => $computed['profit_amount'],
                'base_selling_price' => $computed['base_selling_price'],
                'base_selling_price_per_unit' => $computed['base_selling_price_per_unit'],
                'tax_status' => $computed['tax']['tax_status'],
                'tax_base_amount' => $computed['tax']['tax_base_amount'],
                'tax_estimation_amount' => $computed['tax']['tax_estimation_amount'],
                'simulated_selling_price' => $computed['tax']['simulated_selling_price'],
                'simulated_selling_price_per_unit' => $computed['tax']['simulated_selling_price_per_unit'],
                'notes' => $payload['notes'],
            ]);

            $calculation->details()->delete();

            if ($computed['detail_rows'] !== []) {
                $calculation->details()->createMany($computed['detail_rows']);
            }

            $calculation->syncTaxSimulation($computed['tax']);
        });

        return redirect()
            ->route('calculations.show', $calculation)
            ->with('success', 'Perhitungan produk berhasil diperbarui.');
    }

    public function destroy(Calculation $calculation): RedirectResponse
    {
        $productName = $calculation->product?->name ?? 'produk';

        DB::transaction(function () use ($calculation): void {
            // Foreign key ON DELETE CASCADE menghapus calculation_details & calculation_taxes,
            // sementara record master Product tetap dipertahankan.
            $calculation->delete();
        });

        return redirect()
            ->route('calculations.index')
            ->with('success', "Perhitungan aktif untuk \"{$productName}\" berhasil dihapus. Data master Produk tetap tersimpan.");
    }

    /**
     * Validasi parameter input perhitungan dan penyaringan baris biaya dinamis.
     *
     * @return array{
     *     product_id: int,
     *     quantity: string,
     *     unit_cost: string,
     *     profit_margin_percent: string,
     *     procurement_costs: list<array{cost_component_id: int, amount: string, notes: ?string}>,
     *     operational_costs: list<array{cost_component_id: int, amount: string, notes: ?string}>,
     *     notes: ?string
     * }
     */
    private function validateCalculationPayload(Request $request, ?Calculation $existingCalculation): array
    {
        $procurementRows = $this->filterSubmittedCostRows($request->input('procurement_costs', []));
        $operationalRows = $this->filterSubmittedCostRows($request->input('operational_costs', []));

        $request->merge([
            'procurement_costs' => $procurementRows,
            'operational_costs' => $operationalRows,
            'notes' => ($notes = trim((string) $request->input('notes', ''))) !== '' ? $notes : null,
        ]);

        $rules = [
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'unit_cost' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'profit_margin_percent' => ['required', 'numeric', 'gte:0', 'lte:999.9999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'procurement_costs' => ['nullable', 'array'],
            'procurement_costs.*.cost_component_id' => [
                'required',
                'integer',
                Rule::exists('cost_components', 'id')->where('type', CostComponent::TYPE_PROCUREMENT),
            ],
            'procurement_costs.*.amount' => ['required', 'numeric', 'gte:0', 'max:999999999999.99'],
            'procurement_costs.*.notes' => ['nullable', 'string', 'max:500'],
            'operational_costs' => ['nullable', 'array'],
            'operational_costs.*.cost_component_id' => [
                'required',
                'integer',
                Rule::exists('cost_components', 'id')->where('type', CostComponent::TYPE_OPERATIONAL),
            ],
            'operational_costs.*.amount' => ['required', 'numeric', 'gte:0', 'max:999999999999.99'],
            'operational_costs.*.notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($existingCalculation === null) {
            $rules['product_id'] = [
                'required',
                'integer',
                Rule::exists('products', 'id'),
                Rule::unique('calculations', 'product_id'),
            ];
        }

        $messages = [
            'product_id.required' => 'Produk wajib dipilih dari Master Produk.',
            'product_id.exists' => 'Produk yang dipilih tidak terdaftar pada Master Produk.',
            'product_id.unique' => 'Produk ini sudah memiliki perhitungan aktif. Gunakan Edit / Hitung Ulang.',
            'quantity.required' => 'Kuantitas wajib diisi.',
            'quantity.numeric' => 'Kuantitas harus berupa angka.',
            'quantity.gt' => 'Kuantitas harus lebih besar dari nol.',
            'unit_cost.required' => 'Harga modal per unit wajib diisi.',
            'unit_cost.numeric' => 'Harga modal per unit harus berupa angka.',
            'unit_cost.gt' => 'Harga modal per unit harus lebih besar dari nol.',
            'profit_margin_percent.required' => 'Target keuntungan (%) wajib diisi.',
            'profit_margin_percent.numeric' => 'Target keuntungan (%) harus berupa angka.',
            'profit_margin_percent.gte' => 'Target keuntungan (%) tidak boleh bernilai negatif.',
            'profit_margin_percent.lte' => 'Target keuntungan (%) melebihi batas maksimum.',
            'procurement_costs.*.cost_component_id.required' => 'Komponen biaya pengadaan wajib dipilih.',
            'procurement_costs.*.cost_component_id.exists' => 'Komponen biaya pengadaan tidak valid atau bukan bertipe Biaya Pengadaan.',
            'procurement_costs.*.amount.required' => 'Nominal biaya pengadaan wajib diisi.',
            'procurement_costs.*.amount.numeric' => 'Nominal biaya pengadaan harus berupa angka.',
            'procurement_costs.*.amount.gte' => 'Nominal biaya pengadaan tidak boleh negatif.',
            'operational_costs.*.cost_component_id.required' => 'Komponen biaya operasional wajib dipilih.',
            'operational_costs.*.cost_component_id.exists' => 'Komponen biaya operasional tidak valid atau bukan bertipe Biaya Operasional.',
            'operational_costs.*.amount.required' => 'Nominal biaya operasional wajib diisi.',
            'operational_costs.*.amount.numeric' => 'Nominal biaya operasional harus berupa angka.',
            'operational_costs.*.amount.gte' => 'Nominal biaya operasional tidak boleh negatif.',
        ];

        $validated = $request->validate($rules, $messages);

        // Tolak percobaan mengganti product_id pada saat Edit/Hitung Ulang bila dikirim secara eksplisit.
        if (
            $existingCalculation !== null
            && $request->filled('product_id')
            && (int) $request->input('product_id') !== $existingCalculation->product_id
        ) {
            throw ValidationException::withMessages([
                'product_id' => 'Produk pada perhitungan aktif tidak dapat diganti saat Edit / Hitung Ulang.',
            ]);
        }

        return [
            'product_id' => $existingCalculation?->product_id ?? (int) $validated['product_id'],
            'quantity' => $this->normalizeDecimalString($validated['quantity'], 2),
            'unit_cost' => $this->normalizeDecimalString($validated['unit_cost'], 2),
            'profit_margin_percent' => $this->normalizeDecimalString($validated['profit_margin_percent'], 4),
            'procurement_costs' => array_map(fn (array $row): array => [
                'cost_component_id' => (int) $row['cost_component_id'],
                'amount' => $this->normalizeDecimalString($row['amount'], 2),
                'notes' => ($n = trim((string) ($row['notes'] ?? ''))) !== '' ? $n : null,
            ], $validated['procurement_costs'] ?? []),
            'operational_costs' => array_map(fn (array $row): array => [
                'cost_component_id' => (int) $row['cost_component_id'],
                'amount' => $this->normalizeDecimalString($row['amount'], 2),
                'notes' => ($n = trim((string) ($row['notes'] ?? ''))) !== '' ? $n : null,
            ], $validated['operational_costs'] ?? []),
            'notes' => $validated['notes'] ?? null,
        ];
    }

    /**
     * Mesin kalkulasi HPP, keuntungan (berdasarkan Total Modal), dan Harga Jual Dasar
     * menggunakan PHP BCMath agar presisi desimal terjaga tanpa binary floating point.
     *
     * @param  array{
     *     product_id: int,
     *     quantity: string,
     *     unit_cost: string,
     *     profit_margin_percent: string,
     *     procurement_costs: list<array{cost_component_id: int, amount: string, notes: ?string}>,
     *     operational_costs: list<array{cost_component_id: int, amount: string, notes: ?string}>,
     *     notes: ?string
     * }  $payload
     * @return array<string, mixed>
     */
    private function computePricing(array $payload): array
    {
        $quantity = $payload['quantity'];
        $unitCost = $payload['unit_cost'];
        $marginPercent = $payload['profit_margin_percent'];

        // Total Modal = Q * M
        $totalCost = $this->bcRound(bcmul($quantity, $unitCost, 8), 2);

        // Total Biaya Pengadaan & Operasional
        $procurementTotal = '0.00';
        $detailRows = [];

        foreach ($payload['procurement_costs'] as $row) {
            $procurementTotal = bcadd($procurementTotal, $row['amount'], 2);
            $detailRows[] = [
                'cost_component_id' => $row['cost_component_id'],
                'amount' => $row['amount'],
                'notes' => $row['notes'],
            ];
        }

        $operationalTotal = '0.00';

        foreach ($payload['operational_costs'] as $row) {
            $operationalTotal = bcadd($operationalTotal, $row['amount'], 2);
            $detailRows[] = [
                'cost_component_id' => $row['cost_component_id'],
                'amount' => $row['amount'],
                'notes' => $row['notes'],
            ];
        }

        // Total HPP = Total Modal + Total Biaya Pengadaan + Total Biaya Operasional
        $totalHpp = bcadd(bcadd($totalCost, $procurementTotal, 2), $operationalTotal, 2);

        // HPP per Unit = Total HPP / Q
        $hppPerUnit = $this->bcRound(bcdiv($totalHpp, $quantity, 8), 2);

        // Nominal Keuntungan = Total Modal * (Target Keuntungan / 100) [BUKAN dari HPP]
        $marginRatio = bcdiv($marginPercent, '100', 8);
        $profitAmount = $this->bcRound(bcmul($totalCost, $marginRatio, 8), 2);

        // Harga Jual Dasar Total = Total HPP + Nominal Keuntungan
        $baseSellingPrice = bcadd($totalHpp, $profitAmount, 2);

        // Harga Jual Dasar per Unit = Harga Jual Dasar Total / Q
        $baseSellingPricePerUnit = $this->bcRound(bcdiv($baseSellingPrice, $quantity, 8), 2);

        // Simulasi Estimasi PPN otomatis (D07: DPP Nilai Lain = Harga Jual Dasar × 11/12; Estimasi PPN = DPP × 12%)
        $taxSimulation = Calculation::calculateTaxSimulation($baseSellingPrice, $quantity);

        return [
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'procurement_cost_total' => $procurementTotal,
            'operational_cost_total' => $operationalTotal,
            'total_hpp' => $totalHpp,
            'hpp_per_unit' => $hppPerUnit,
            'profit_margin_percent' => $marginPercent,
            'profit_amount' => $profitAmount,
            'base_selling_price' => $baseSellingPrice,
            'base_selling_price_per_unit' => $baseSellingPricePerUnit,
            'tax' => $taxSimulation,
            'detail_rows' => $detailRows,
        ];
    }

    /**
     * Abaikan baris dinamis yang seluruh kolomnya kosong.
     *
     * @param  mixed  $rows
     * @return list<array<string, mixed>>
     */
    private function filterSubmittedCostRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $filtered = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $componentId = trim((string) ($row['cost_component_id'] ?? ''));
            $amount = trim((string) ($row['amount'] ?? ''));
            $notes = trim((string) ($row['notes'] ?? ''));

            if ($componentId === '' && $amount === '' && $notes === '') {
                continue;
            }

            $filtered[] = [
                'cost_component_id' => $componentId,
                'amount' => $amount,
                'notes' => $notes,
            ];
        }

        return $filtered;
    }

    private function normalizeDecimalString(string|int|float $value, int $scale): string
    {
        $raw = trim((string) $value);

        // Tangani notasi ilmiah atau format angka PHP secara aman
        if (str_contains(strtolower($raw), 'e')) {
            $raw = number_format((float) $raw, $scale + 4, '.', '');
        }

        return $this->bcRound($raw, $scale);
    }

    private function bcRound(string $number, int $precision = 2): string
    {
        return Calculation::bcRound($number, $precision);
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000' && in_array((int) $driverCode, [1062, 19], true);
    }
}
