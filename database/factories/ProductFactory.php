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
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name) . '-' . Str::random(5),
            'description' => fake()->sentence(12),
            'price' => fake()->randomFloat(2, 10, 500),
            'compare_price' => fake()->optional()->randomFloat(2, 20, 600),
            'stock' => fake()->numberBetween(1, 150),
            'images' => [
                fake()->imageUrl(640, 640, 'products', true, 'product-1'),
                fake()->imageUrl(640, 640, 'products', true, 'product-2'),
            ],
            'status' => fake()->randomElement(['active', 'draft', 'archived']),
            'is_featured' => fake()->boolean(20),
        ];
    }
}
