<?php
namespace Database\Factories;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<StockMovement> */
class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;
    public function definition(): array { return ['product_id' => \App\Models\Product::factory(), 'user_id' => \App\Models\User::factory(), 'type' => fake()->randomElement(['entrada', 'saida']), 'quantity' => fake()->numberBetween(1, 50), 'reason' => fake()->optional()->sentence(), 'balance_after' => fake()->numberBetween(0, 200), 'created_at' => now()]; }
}
