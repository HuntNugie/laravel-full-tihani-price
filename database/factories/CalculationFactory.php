<?php

namespace Database\Factories;

use App\Models\Calculation;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Calculation>
 */
class CalculationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = 10.00;
        $unitCost = 50000.00;
        $totalCost = 500000.00;
        $procurementTotal = 60000.00;
        $operationalTotal = 40000.00;
        $totalHpp = 600000.00;
        $hppPerUnit = 60000.00;
        $marginPercent = 10.0000;
        $profitAmount = 50000.00;
        $baseSellingPrice = 650000.00;
        $baseSellingPricePerUnit = 65000.00;

        return [
            'product_id' => Product::factory(),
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
            'tax_status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => null,
            'tax_estimation_amount' => null,
            'simulated_selling_price' => null,
            'simulated_selling_price_per_unit' => null,
            'notes' => 'Fixture sintetis untuk pengembangan dan pengujian.',
        ];
    }

    public function withTaxSimulation(): static
    {
        return $this->state(function (array $attributes): array {
            $basePrice = number_format((float) ($attributes['base_selling_price'] ?? 650000), 2, '.', '');
            $qty = number_format((float) ($attributes['quantity'] ?? 10), 2, '.', '');
            $tax = Calculation::calculateTaxSimulation($basePrice, $qty);

            return [
                'tax_status' => $tax['tax_status'],
                'tax_base_amount' => $tax['tax_base_amount'],
                'tax_estimation_amount' => $tax['tax_estimation_amount'],
                'simulated_selling_price' => $tax['simulated_selling_price'],
                'simulated_selling_price_per_unit' => $tax['simulated_selling_price_per_unit'],
            ];
        });
    }
}
