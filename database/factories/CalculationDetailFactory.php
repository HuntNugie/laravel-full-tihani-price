<?php

namespace Database\Factories;

use App\Models\Calculation;
use App\Models\CalculationDetail;
use App\Models\CostComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalculationDetail>
 */
class CalculationDetailFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'calculation_id' => Calculation::factory(),
            'cost_component_id' => CostComponent::factory(),
            'amount' => 25000.00,
            'notes' => 'Rincian biaya sintetis.',
        ];
    }
}
