<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Registra uma entrada/saída com lock na linha do produto.
 *
 * Reutilizável por HTTP e CLI: recebe o produto e o usuário já resolvidos.
 */
class CreateMovement
{
    public const MAX_QUANTITY = 1_000_000;

    public function execute(
        Product $product,
        User $user,
        MovementType $type,
        int $quantity,
        ?string $reason = null,
    ): StockMovement {
        $reason = $this->normalizeReason($type, $reason);

        return DB::transaction(function () use ($product, $user, $type, $quantity, $reason) {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                throw new DomainException(
                    'Produto inativo não aceita novas movimentações.',
                    'PRODUTO_INATIVO',
                    ['product_id' => $locked->getKey()],
                );
            }

            if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
                throw new DomainException(
                    'A quantidade deve ser um inteiro entre 1 e 1.000.000.',
                    'VALIDACAO',
                    ['quantity' => $quantity],
                );
            }

            $balance = (int) $locked->stock_balance;

            if ($type === MovementType::Saida && $balance < $quantity) {
                throw new DomainException(
                    "Saldo insuficiente: disponível {$balance}, solicitado {$quantity}.",
                    'SALDO_INSUFICIENTE',
                    ['stock_balance' => $balance, 'requested' => $quantity],
                );
            }

            $newBalance = $type === MovementType::Entrada
                ? $balance + $quantity
                : $balance - $quantity;

            $locked->stock_balance = $newBalance;
            $locked->save();

            return StockMovement::create([
                'product_id' => $locked->getKey(),
                'user_id' => $user->getKey(),
                'type' => $type,
                'quantity' => $quantity,
                'reason' => $reason,
                'balance_after' => $newBalance,
                'created_at' => now(),
            ]);
        });
    }

    private function normalizeReason(MovementType $type, ?string $reason): ?string
    {
        $reason = $reason !== null ? trim($reason) : null;

        if ($reason === null || $reason === '') {
            if ($type === MovementType::Saida) {
                throw new DomainException(
                    'O motivo é obrigatório para saídas.',
                    'MOTIVO_OBRIGATORIO',
                );
            }

            return null;
        }

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
            throw new DomainException(
                'O motivo deve ter entre 3 e 500 caracteres.',
                'VALIDACAO',
                ['reason' => $reason],
            );
        }

        return $reason;
    }
}
