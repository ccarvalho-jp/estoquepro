<?php

declare(strict_types=1);

/**
 * Prepara o cenário do harness: categoria, usuário e produto com saldo 10.
 *
 * O saldo 10 é criado por uma movimentação de entrada real, para que o cache
 * stock_balance fique coerente com o histórico (stock:reconcile sem divergência).
 *
 * Saída: JSON com product_id, user_id e stock_balance.
 */

require __DIR__.'/bootstrap.php';

use App\Actions\CreateMovement;
use App\Enums\MovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$database = DB::connection()->getDatabaseName();

if ($database !== 'estoquepro_concurrency') {
    fwrite(STDERR, "setup: banco inesperado '{$database}' (esperado estoquepro_concurrency)\n");
    exit(1);
}

$category = Category::create(['name' => 'Concorrência']);
$user = User::create([
    'name' => 'Harness Concorrência',
    'email' => 'harness+'.bin2hex(random_bytes(4)).'@estoquepro.local',
    'password' => 'password',
    'role' => 'operador',
]);
$product = Product::create([
    'sku' => 'HARNESS-'.strtoupper(bin2hex(random_bytes(3))),
    'name' => 'Produto do harness',
    'category_id' => $category->id,
    'stock_balance' => 0,
    'is_active' => true,
]);

(new CreateMovement())->execute($product, $user, MovementType::Entrada, 10, 'Carga inicial do harness');
$product->refresh();

echo json_encode([
    'product_id' => $product->id,
    'user_id' => $user->id,
    'stock_balance' => (int) $product->stock_balance,
], JSON_UNESCAPED_UNICODE), PHP_EOL;
