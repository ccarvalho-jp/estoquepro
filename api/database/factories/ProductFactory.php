<?php
namespace Database\Factories;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;
    public function definition(): array { $cost = fake()->numberBetween(100, 100000); return ['sku' => fake()->unique()->bothify('SKU-####??'), 'name' => fake()->words(3, true), 'category_id' => \App\Models\Category::factory(), 'supplier_id' => fake()->boolean(75) ? \App\Models\Supplier::factory() : null, 'cost_price_cents' => $cost, 'sale_price_cents' => $cost + fake()->numberBetween(0, 50000), 'min_stock' => fake()->numberBetween(0, 20), 'stock_balance' => 0, 'is_active' => true]; }
}
