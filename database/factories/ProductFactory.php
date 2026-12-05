<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'reference' => 'PRD-'.fake()->unique()->numerify('######'),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 5, 800),
            'cost_price' => fake()->randomFloat(2, 2, 400),
            'stock' => fake()->numberBetween(0, 120),
            'stock_alert' => fake()->numberBetween(2, 10),
            'image' => fake()->randomElement([
                'images/products/prd-info-001.svg',
                'images/products/prd-info-002.svg',
                'images/products/prd-info-003.svg',
                'images/products/prd-acc-001.svg',
                'images/products/prd-acc-002.svg',
                'images/products/prd-acc-003.svg',
                'images/products/prd-mob-001.svg',
                'images/products/prd-mob-002.svg',
                'images/products/prd-aud-001.svg',
                'images/products/prd-aud-002.svg',
                'images/products/prd-pap-001.svg',
                'images/products/prd-pap-002.svg',
            ]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
