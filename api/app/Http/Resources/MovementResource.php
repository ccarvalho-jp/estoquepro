<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\StockMovement */
class MovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'sku' => $this->product->sku,
                'name' => $this->product->name,
            ]),
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'type' => $this->type->value,
            'quantity' => (int) $this->quantity,
            'reason' => $this->reason,
            'reversal_of_id' => $this->reversal_of_id,
            'reversal_of' => $this->whenLoaded('reversalOf', fn () => $this->reversalOf ? [
                'id' => $this->reversalOf->id,
                'type' => $this->reversalOf->type->value,
                'quantity' => (int) $this->reversalOf->quantity,
                'created_at' => $this->reversalOf->created_at?->toIso8601String(),
            ] : null),
            'reversed_by_id' => $this->whenLoaded('reversal', fn () => $this->reversal?->id),
            'balance_after' => (int) $this->balance_after,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
