<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PRD-' . fake()->unique()->numerify('####'),
            'name' => 'Produk Sintetis ' . fake()->words(2, true),
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
        ];
    }
}
