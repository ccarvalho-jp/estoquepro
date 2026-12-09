<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class StockPositionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $balance = (int) $this->stock_balance;
        $minimum = (int) $this->min_stock;
        $cost = (int) $this->cost_price_cents;

        return [
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'supplier' => $this->supplier ? ['id' => $this->supplier->id, 'name' => $this->supplier->name] : null,
            'cost_price_cents' => $cost,
            'sale_price_cents' => (int) $this->sale_price_cents,
            'min_stock' => $minimum,
            'stock_balance' => $balance,
            'stock_value_cents' => $balance * $cost,
            'status' => $this->is_active && $balance <= $minimum ? 'BAIXO' : 'OK',
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
