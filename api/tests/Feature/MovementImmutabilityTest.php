<?php

namespace Tests\Feature;

use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private function movement(): StockMovement
    {
        return StockMovement::factory()->create([
            'product_id' => Product::factory()->create(['stock_balance' => 5])->id,
            'user_id' => User::factory()->create()->id,
            'type' => 'entrada',
            'quantity' => 5,
            'balance_after' => 5,
        ]);
    }

    public function test_model_update_throws_domain_exception(): void
    {
        $movement = $this->movement();

        $this->expectException(DomainException::class);

        try {
            $movement->update(['quantity' => 99]);
        } finally {
            $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'quantity' => 5]);
        }
    }

    public function test_model_delete_throws_domain_exception(): void
    {
        $movement = $this->movement();

        $this->expectException(DomainException::class);

        try {
            $movement->delete();
        } finally {
            $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
        }
    }

    public function test_movement_has_no_update_or_delete_routes(): void
    {
        $movement = $this->movement();
        $token = User::factory()->create(['role' => 'admin'])->createToken('auth')->plainTextToken;

        foreach (['putJson', 'patchJson', 'deleteJson'] as $method) {
            $response = $this->withToken($token)
                ->{$method}("/api/movements/{$movement->id}", ['quantity' => 1]);

            $this->assertContains($response->status(), [404, 405], "Método {$method} deveria ser bloqueado");
        }

        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'quantity' => 5]);
    }

    public function test_movement_does_not_have_updated_at(): void
    {
        $movement = $this->movement();

        $this->assertArrayNotHasKey('updated_at', $movement->getAttributes());
        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
    }
}
