<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Roda em local OU quando explicitamente habilitado (demo em produção: SEED_DEMO=true).
        if (! app()->environment('local') && ! filter_var(config('demo.seed', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        DB::transaction(function () {
            $admin = User::firstOrCreate(['email' => config('demo.admin_email')], ['name' => 'Admin Demo', 'password' => Hash::make((string) config('demo.admin_password')), 'role' => 'admin']);
            $operator = User::firstOrCreate(['email' => config('demo.operator_email')], ['name' => 'Operador Demo', 'password' => Hash::make((string) config('demo.operator_password')), 'role' => 'operador']);
            $categories = collect(['Alimentos', 'Bebidas', 'Limpeza', 'Escritório', 'Eletrônicos'])->map(fn ($name) => Category::firstOrCreate(['name' => $name]));
            $suppliers = collect(['Fornecedor Norte', 'Fornecedor Sul', 'Distribuidora Central', 'Atacado Brasil'])->map(fn ($name) => Supplier::firstOrCreate(['name' => $name]));
            $targets = [15, 2, 0, 8, 30, 1, 12, 6, 0, 25, 4, 10];
            foreach ($targets as $i => $target) {
                $minimum = [10, 5, 0, 8, 12, 3, 6, 4, 0, 15, 5, 7][$i];
                $product = Product::firstOrCreate(['sku' => sprintf('DEMO-%03d', $i + 1)], [
                    'name' => ['Arroz', 'Café', 'Detergente', 'Caderno', 'Água', 'Sabão', 'Açúcar', 'Caneta', 'Chá', 'Papel', 'Óleo', 'Pilha'][$i],
                    'category_id' => $categories[$i % 5]->id, 'supplier_id' => $suppliers[$i % 4]->id,
                    'cost_price_cents' => 500 + $i * 125, 'sale_price_cents' => 700 + $i * 150,
                    'min_stock' => $minimum, 'stock_balance' => 0, 'is_active' => $i !== 11,
                ]);
                if ($product->movements()->exists()) {
                    continue;
                }
                $balance = 0;
                $base = now()->subDays(55 - $i)->startOfDay();
                $initial = max($target, 1);
                $movement = StockMovement::create(['product_id' => $product->id, 'user_id' => $admin->id, 'type' => 'entrada', 'quantity' => $initial, 'reason' => 'Reposição inicial do estoque', 'balance_after' => $balance += $initial, 'created_at' => $base]);
                if ($target === 0) {
                    StockMovement::create(['product_id' => $product->id, 'user_id' => $operator->id, 'type' => 'saida', 'quantity' => 1, 'reason' => 'Baixa de item avariado', 'balance_after' => $balance -= 1, 'created_at' => $base->copy()->addDays(6)]);
                } elseif ($target > 1 && $i % 2 === 0) {
                    $out = min(2, $target - 1);
                    $outMovement = StockMovement::create(['product_id' => $product->id, 'user_id' => $operator->id, 'type' => 'saida', 'quantity' => $out, 'reason' => 'Atendimento de pedido de cliente', 'balance_after' => $balance -= $out, 'created_at' => $base->copy()->addDays(8)]);
                    if ($i === 0) {
                        StockMovement::create(['product_id' => $product->id, 'user_id' => $admin->id, 'type' => 'entrada', 'quantity' => $out, 'reason' => 'Estorno da saída registrada incorretamente', 'reversal_of_id' => $outMovement->id, 'balance_after' => $balance += $out, 'created_at' => $base->copy()->addDays(12)]);
                    }
                }
                $product->update(['stock_balance' => $balance]);
            }
        });
    }
}
