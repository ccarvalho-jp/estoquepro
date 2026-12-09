<?php

namespace App\Http\Resources;

use App\Enums\MovementType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\StockMovement */
class ReportMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $quantity = (int) $this->quantity;

        return [
            'id' => $this->id,
            'created_at' => $this->created_at?->toIso8601String(),
            'product' => [
                'id' => $this->product->id,
                'sku' => $this->product->sku,
                'name' => $this->product->name,
            ],
            'product_id' => $this->product_id,
            'type' => $this->type->value,
            'quantity' => $quantity,
            'delta' => $this->type === MovementType::Entrada ? $quantity : -$quantity,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'user_id' => $this->user_id,
            'reason' => $this->reason,
            'reversal_of_id' => $this->reversal_of_id,
            'balance_after' => (int) $this->balance_after,
        ];
    }
}
