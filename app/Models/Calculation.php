<?php

namespace App\Models;

use Database\Factories\CalculationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Calculation extends Model
{
    /** @use HasFactory<CalculationFactory> */
    use HasFactory;

    public const TAX_STATUS_NOT_AVAILABLE = 'not_available';

    public const TAX_STATUS_PENDING_VALIDATION = 'pending_validation';

    public const TAX_STATUS_AVAILABLE = 'available';

    public const TAX_STATUS_NOT_APPLICABLE = 'not_applicable';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'procurement_cost_total',
        'operational_cost_total',
        'total_hpp',
        'hpp_per_unit',
        'profit_margin_percent',
        'profit_amount',
        'base_selling_price',
        'base_selling_price_per_unit',
        'tax_status',
        'tax_base_amount',
        'tax_estimation_amount',
        'simulated_selling_price',
        'simulated_selling_price_per_unit',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'procurement_cost_total' => 'decimal:2',
            'operational_cost_total' => 'decimal:2',
            'total_hpp' => 'decimal:2',
            'hpp_per_unit' => 'decimal:2',
            'profit_margin_percent' => 'decimal:4',
            'profit_amount' => 'decimal:2',
            'base_selling_price' => 'decimal:2',
            'base_selling_price_per_unit' => 'decimal:2',
            'tax_base_amount' => 'decimal:2',
            'tax_estimation_amount' => 'decimal:2',
            'simulated_selling_price' => 'decimal:2',
            'simulated_selling_price_per_unit' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(CalculationDetail::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(CalculationTax::class);
    }

    public function primaryTax(): ?CalculationTax
    {
        if ($this->relationLoaded('taxes')) {
            return $this->taxes->firstWhere('tax_type', (string) config('tax.ppn.tax_type', 'PPN'))
                ?? $this->taxes->first();
        }

        return $this->taxes()
            ->where('tax_type', (string) config('tax.ppn.tax_type', 'PPN'))
            ->first() ?? $this->taxes()->first();
    }

    /**
     * Menghitung simulasi estimasi PPN (D07 — skema umum BKP non-mewah PMK 131/2024)
     * menggunakan BCMath presisi tinggi tanpa pembulatan DPP secara prematur.
     *
     * @return array{
     *     tax_status: string,
     *     tax_type: string,
     *     scenario: string,
     *     dpp_factor_numerator: int,
     *     dpp_factor_denominator: int,
     *     tax_base_amount: string,
     *     tax_rate: string,
     *     tax_estimation_amount: string,
     *     simulated_selling_price: string,
     *     simulated_selling_price_per_unit: ?string,
     *     parameter_notes: string,
     *     regulation_reference: string,
     *     simulation_disclaimer: string
     * }
     */
    public static function calculateTaxSimulation(string $baseSellingPrice, ?string $quantity = null): array
    {
        $numerator = (int) config('tax.ppn.dpp_factor_numerator', 11);
        $denominator = max(1, (int) config('tax.ppn.dpp_factor_denominator', 12));
        $ratePercent = (string) config('tax.ppn.rate_percent', '12.0000');

        // DPP Nilai Lain (presisi penuh untuk perhitungan lanjutan agar tidak terjadi pembulatan prematur)
        $exactDpp = bcdiv(bcmul($baseSellingPrice, (string) $numerator, 12), (string) $denominator, 12);
        $taxBaseAmount = self::bcRound($exactDpp, 2);

        // Estimasi PPN = (Harga Jual Dasar × numerator × ratePercent) / (denominator × 100)
        // Untuk 11/12 × 12%, secara matematis tepat = Harga Jual Dasar × 11%
        $taxNumerator = bcmul(bcmul($baseSellingPrice, (string) $numerator, 12), $ratePercent, 12);
        $taxDenominator = bcmul((string) $denominator, '100', 12);
        $taxEstimationAmount = self::bcRound(bcdiv($taxNumerator, $taxDenominator, 12), 2);

        // Harga Jual Simulasi = Harga Jual Dasar + Estimasi PPN
        $simulatedSellingPrice = bcadd($baseSellingPrice, $taxEstimationAmount, 2);

        // Harga Jual Simulasi per Unit = Harga Jual Simulasi / Kuantitas
        $simulatedSellingPricePerUnit = null;
        if ($quantity !== null && bccomp($quantity, '0', 8) > 0) {
            $simulatedSellingPricePerUnit = self::bcRound(bcdiv($simulatedSellingPrice, $quantity, 8), 2);
        }

        return [
            'tax_status' => self::TAX_STATUS_AVAILABLE,
            'tax_type' => (string) config('tax.ppn.tax_type', 'PPN'),
            'scenario' => (string) config('tax.ppn.scenario', 'bkp_non_mewah_umum'),
            'dpp_factor_numerator' => $numerator,
            'dpp_factor_denominator' => $denominator,
            'tax_base_amount' => $taxBaseAmount,
            'tax_rate' => self::bcRound($ratePercent, 4),
            'tax_estimation_amount' => $taxEstimationAmount,
            'simulated_selling_price' => $simulatedSellingPrice,
            'simulated_selling_price_per_unit' => $simulatedSellingPricePerUnit,
            'parameter_notes' => (string) config('tax.ppn.parameter_notes', ''),
            'regulation_reference' => (string) config('tax.ppn.regulation_reference', ''),
            'simulation_disclaimer' => (string) config('tax.ppn.disclaimer', ''),
        ];
    }

    /**
     * Sinkronisasi satu record calculation_taxes aktif (tanpa duplikasi) secara atomik.
     *
     * @param  array<string, mixed>  $taxData
     */
    public function syncTaxSimulation(array $taxData): CalculationTax
    {
        $taxType = (string) ($taxData['tax_type'] ?? config('tax.ppn.tax_type', 'PPN'));

        // Pastikan tidak ada duplikasi baris untuk jenis pajak yang sama
        $existingIds = $this->taxes()
            ->where('tax_type', $taxType)
            ->orderBy('id')
            ->pluck('id');

        if ($existingIds->count() > 1) {
            $this->taxes()
                ->where('tax_type', $taxType)
                ->where('id', '!=', $existingIds->first())
                ->delete();
        }

        return $this->taxes()->updateOrCreate(
            ['tax_type' => $taxType],
            [
                'scenario' => $taxData['scenario'],
                'status' => $taxData['tax_status'],
                'tax_base_amount' => $taxData['tax_base_amount'],
                'dpp_factor_numerator' => $taxData['dpp_factor_numerator'],
                'dpp_factor_denominator' => $taxData['dpp_factor_denominator'],
                'tax_rate' => $taxData['tax_rate'],
                'tax_amount' => $taxData['tax_estimation_amount'],
                'simulated_total_amount' => $taxData['simulated_selling_price'],
                'parameter_notes' => $taxData['parameter_notes'],
                'regulation_reference' => $taxData['regulation_reference'],
                'simulation_disclaimer' => $taxData['simulation_disclaimer'],
            ]
        );
    }

    public static function bcRound(string $number, int $precision = 2): string
    {
        $isNegative = str_starts_with($number, '-');
        $absValue = $isNegative ? substr($number, 1) : $number;

        if (! str_contains($absValue, '.')) {
            $rounded = bcadd($absValue, '0', $precision);
        } else {
            $increment = '0.'.str_repeat('0', $precision).'5';
            $rounded = bcadd($absValue, $increment, $precision);
        }

        if ($isNegative && bccomp($rounded, '0', $precision) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }

    public function taxStatusLabel(): string
    {
        return match ($this->tax_status) {
            self::TAX_STATUS_AVAILABLE => 'Tersedia (Simulasi)',
            self::TAX_STATUS_PENDING_VALIDATION => 'Menunggu validasi',
            self::TAX_STATUS_NOT_APPLICABLE => 'Tidak berlaku',
            default => 'Belum tersedia',
        };
    }

    public function hasValidatedTaxEstimation(): bool
    {
        return $this->tax_status === self::TAX_STATUS_AVAILABLE
            && $this->tax_estimation_amount !== null;
    }

    public function resolvedSimulatedSellingPrice(): ?string
    {
        if (! $this->hasValidatedTaxEstimation()) {
            return null;
        }

        if ($this->simulated_selling_price !== null) {
            return (string) $this->simulated_selling_price;
        }

        return bcadd((string) $this->base_selling_price, (string) $this->tax_estimation_amount, 2);
    }

    public function resolvedSimulatedSellingPricePerUnit(): ?string
    {
        if (! $this->hasValidatedTaxEstimation()) {
            return null;
        }

        if ($this->simulated_selling_price_per_unit !== null) {
            return (string) $this->simulated_selling_price_per_unit;
        }

        $totalSimulated = $this->resolvedSimulatedSellingPrice();
        $qty = (string) $this->quantity;

        if ($totalSimulated === null || bccomp($qty, '0', 8) <= 0) {
            return null;
        }

        return self::bcRound(bcdiv($totalSimulated, $qty, 8), 2);
    }

    public function formattedQuantity(): string
    {
        $numeric = (string) $this->quantity;
        if (str_contains($numeric, '.')) {
            $numeric = rtrim(rtrim($numeric, '0'), '.');
        }

        $parts = explode('.', $numeric);
        $integerPart = number_format((int) $parts[0], 0, ',', '.');

        return isset($parts[1]) && $parts[1] !== ''
            ? $integerPart.','.$parts[1]
            : $integerPart;
    }

    public static function formatRupiah(string|int|float|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        $value = (float) $amount;
        $hasCents = abs($value - round($value)) > 0.00001;

        return 'Rp'.number_format($value, $hasCents ? 2 : 0, ',', '.');
    }

    public static function formatPercent(string|int|float|null $percent): string
    {
        if ($percent === null) {
            return '0%';
        }

        $numeric = number_format((float) $percent, 4, '.', '');
        $numeric = rtrim(rtrim($numeric, '0'), '.');
        $numeric = str_replace('.', ',', $numeric);

        return $numeric.'%';
    }
}
