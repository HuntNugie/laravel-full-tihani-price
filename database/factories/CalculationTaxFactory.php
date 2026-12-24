<?php

namespace Database\Factories;

use App\Models\Calculation;
use App\Models\CalculationTax;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalculationTax>
 */
class CalculationTaxFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'calculation_id' => Calculation::factory(),
            'tax_type' => 'PPN',
            'status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => null,
            'tax_rate' => null,
            'tax_amount' => null,
            'parameter_notes' => 'Menunggu validasi aturan pajak D07.',
            'simulation_disclaimer' => 'Simulasi informasi non-PKP; bukan pungutan PPN keluaran.',
        ];
    }
}
