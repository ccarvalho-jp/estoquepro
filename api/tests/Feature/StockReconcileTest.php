<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockReconcileTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_and_fixes_divergent_cached_balance_without_changing_movements(): void
    {
        $product = Product::factory()->create(['sku' => 'REC-001', 'stock_balance' => 3]);
        $user = User::factory()->create();

        StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'entrada',
            'quantity' => 5,
            'balance_after' => 5,
            'reason' => null,
        ]);
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'saida',
            'quantity' => 2,
            'balance_after' => 3,
            'reason' => 'Venda',
        ]);
        DB::table('products')->where('id', $product->id)->update(['stock_balance' => 10]);

        $before = DB::table('stock_movements')->where('product_id', $product->id)->orderBy('id')->get()->toArray();

        $exitCode = Artisan::call('stock:reconcile');
        $output = Artisan::output();
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('REC-001', $output);
        $this->assertStringContainsString('10', $output);
        $this->assertStringContainsString('3', $output);

        $exitCode = Artisan::call('stock:reconcile', ['--fix' => true]);
        $this->assertSame(0, $exitCode);
        $this->assertSame(3, (int) DB::table('products')->where('id', $product->id)->value('stock_balance'));
        $after = DB::table('stock_movements')->where('product_id', $product->id)->orderBy('id')->get()->toArray();
        $this->assertCount(count($before), $after);
        $this->assertEquals($before, $after);

        $exitCode = Artisan::call('stock:reconcile');
        $output = Artisan::output();
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Nenhuma divergência encontrada.', $output);
    }

    public function test_coherent_product_succeeds_without_changes(): void
    {
        $product = Product::factory()->create(['sku' => 'REC-COHERENT', 'stock_balance' => 0]);
        $before = DB::table('products')->where('id', $product->id)->value('stock_balance');

        $exitCode = Artisan::call('stock:reconcile');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertSame($before, DB::table('products')->where('id', $product->id)->value('stock_balance'));
        $this->assertStringContainsString('Nenhuma divergência encontrada.', $output);
    }
}
