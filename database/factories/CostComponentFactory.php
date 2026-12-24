<?php

namespace Database\Factories;

use App\Models\CostComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostComponent>
 */
class CostComponentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Komponen Biaya ' . fake()->unique()->words(2, true),
            'type' => fake()->randomElement(CostComponent::TYPES),
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function procurement(): static
    {
        return $this->state(fn () => ['type' => CostComponent::TYPE_PROCUREMENT]);
    }

    public function operational(): static
    {
        return $this->state(fn () => ['type' => CostComponent::TYPE_OPERATIONAL]);
    }
}
