<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementListingTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return User::factory()->create(['role' => 'operador'])->createToken('auth')->plainTextToken;
    }

    public function test_lists_movements_paginated_with_product_and_user(): void
    {
        $product = Product::factory()->create(['name' => 'Produto Lista']);
        $user = User::factory()->create(['name' => 'Operador Lista']);

        StockMovement::factory()->count(25)->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'entrada',
            'quantity' => 1,
            'balance_after' => 1,
        ]);

        $this->withToken($this->token())
            ->getJson('/api/movements')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('data.0.product.name', 'Produto Lista')
            ->assertJsonPath('data.0.user.name', 'Operador Lista');
    }

    public function test_filters_by_product_and_type(): void
    {
        $token = $this->token();
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();

        StockMovement::factory()->create([
            'product_id' => $productA->id, 'user_id' => User::factory()->create()->id,
            'type' => 'entrada', 'quantity' => 2, 'balance_after' => 2,
        ]);
        StockMovement::factory()->create([
            'product_id' => $productA->id, 'user_id' => User::factory()->create()->id,
            'type' => 'saida', 'quantity' => 1, 'balance_after' => 1, 'reason' => 'Saída filtrada',
        ]);
        StockMovement::factory()->create([
            'product_id' => $productB->id, 'user_id' => User::factory()->create()->id,
            'type' => 'entrada', 'quantity' => 3, 'balance_after' => 3,
        ]);

        $this->withToken($token)
            ->getJson("/api/movements?product_id={$productA->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson("/api/movements?product_id={$productA->id}&type=saida")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'saida');
    }

    public function test_filters_by_period_and_rejects_inverted_range(): void
    {
        $token = $this->token();
        $product = Product::factory()->create();
        $user = User::factory()->create();

        $old = now()->subDays(2);
        $recent = now();

        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 1, 'balance_after' => 1, 'created_at' => $old,
        ]);
        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 2, 'balance_after' => 3, 'created_at' => $recent,
        ]);

        $today = $recent->format('Y-m-d');
        $oldDay = $old->format('Y-m-d');

        $this->withToken($token)
            ->getJson("/api/movements?from={$today}&to={$today}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.quantity', 2);

        $this->withToken($token)
            ->getJson("/api/movements?from={$oldDay}&to={$oldDay}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.quantity', 1);

        $this->withToken($token)
            ->getJson("/api/movements?from={$today}&to={$oldDay}")
            ->assertStatus(422)
            ->assertJsonPath('code', 'DATA_INVALIDA');
    }

    public function test_period_filter_includes_early_morning_in_app_timezone(): void
    {
        $token = $this->token();
        $product = Product::factory()->create();
        $user = User::factory()->create();
        $early = now()->startOfDay()->addMinutes(30);

        StockMovement::factory()->create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'entrada', 'quantity' => 1, 'balance_after' => 1, 'created_at' => $early,
        ]);

        $day = $early->format('Y-m-d');

        $this->withToken($token)
            ->getJson("/api/movements?from={$day}&to={$day}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_product_movements_endpoint_returns_only_that_product(): void
    {
        $token = $this->token();
        $product = Product::factory()->create();
        $other = Product::factory()->create();

        StockMovement::factory()->count(3)->create([
            'product_id' => $product->id, 'user_id' => User::factory()->create()->id,
            'type' => 'entrada', 'quantity' => 1, 'balance_after' => 1,
        ]);
        StockMovement::factory()->create([
            'product_id' => $other->id, 'user_id' => User::factory()->create()->id,
            'type' => 'entrada', 'quantity' => 1, 'balance_after' => 1,
        ]);

        $this->withToken($token)
            ->getJson("/api/products/{$product->id}/movements")
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 20);
    }

    public function test_reversal_links_appear_in_listing(): void
    {
        $token = $this->token();
        $product = Product::factory()->create(['stock_balance' => 5, 'min_stock' => 1]);

        $entry = $this->withToken($token)
            ->postJson('/api/movements', [
                'product_id' => $product->id,
                'type' => 'entrada',
                'quantity' => 5,
            ])
            ->json('movement');

        $reversal = $this->withToken($token)
            ->postJson("/api/movements/{$entry['id']}/reversal", ['reason' => 'Estorno para listagem'])
            ->json('movement');

        $listing = $this->withToken($token)
            ->getJson("/api/movements?product_id={$product->id}")
            ->assertOk()
            ->json('data');

        $byId = collect($listing)->keyBy('id');

        $this->assertSame($reversal['id'], $byId[$entry['id']]['reversed_by_id']);
        $this->assertSame($entry['id'], $byId[$reversal['id']]['reversal_of_id']);
        $this->assertSame($entry['id'], $byId[$reversal['id']]['reversal_of']['id']);
    }
}
