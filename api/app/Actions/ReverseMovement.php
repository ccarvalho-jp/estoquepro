<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Exceptions\DomainException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Estorna integralmente uma movimentação criando a movimentação inversa.
 *
 * A original nunca é alterada; o estorno aponta para ela via reversal_of_id.
 */
class ReverseMovement
{
    public function execute(StockMovement $movement, User $user, ?string $reason): StockMovement
    {
        $reason = $reason !== null ? trim($reason) : null;

        if ($reason === null || $reason === '') {
            throw new DomainException(
                'O motivo é obrigatório para estornos.',
                'MOTIVO_OBRIGATORIO',
            );
        }

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
            throw new DomainException(
                'O motivo deve ter entre 3 e 500 caracteres.',
                'VALIDACAO',
                ['reason' => $reason],
            );
        }

        try {
            return DB::transaction(function () use ($movement, $user, $reason) {
                $original = StockMovement::query()
                    ->whereKey($movement->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($original->reversal_of_id !== null) {
                    throw new DomainException(
                        'Não é permitido estornar um estorno.',
                        'ESTORNO_DE_ESTORNO',
                    );
                }

                if (StockMovement::query()->where('reversal_of_id', $original->getKey())->exists()) {
                    throw new DomainException(
                        'Esta movimentação já foi estornada.',
                        'MOVIMENTO_JA_ESTORNADO',
                    );
                }

                $product = Product::query()
                    ->whereKey($original->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $type = $original->type->opposite();
                $quantity = (int) $original->quantity;
                $balance = (int) $product->stock_balance;

                if ($type === MovementType::Saida && $balance < $quantity) {
                    throw new DomainException(
                        "Saldo insuficiente para estornar: disponível {$balance}, necessário {$quantity}.",
                        'SALDO_INSUFICIENTE',
                        ['stock_balance' => $balance, 'requested' => $quantity],
                    );
                }

                $newBalance = $type === MovementType::Entrada
                    ? $balance + $quantity
                    : $balance - $quantity;

                $product->stock_balance = $newBalance;
                $product->save();

                return StockMovement::create([
                    'product_id' => $product->getKey(),
                    'user_id' => $user->getKey(),
                    'type' => $type,
                    'quantity' => $quantity,
                    'reason' => $reason,
                    'reversal_of_id' => $original->getKey(),
                    'balance_after' => $newBalance,
                    'created_at' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23000'
                && str_contains($exception->getMessage(), 'stock_movements_reversal_of_id_unique')) {
                throw new DomainException(
                    'Esta movimentação já foi estornada.',
                    'MOVIMENTO_JA_ESTORNADO',
                );
            }

            throw $exception;
        }
    }
}
