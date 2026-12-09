<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'supplier_id' => $this->supplier_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'supplier' => $this->whenLoaded('supplier', fn () => $this->supplier ? [
                'id' => $this->supplier->id,
                'name' => $this->supplier->name,
            ] : null),
            'cost_price_cents' => (int) $this->cost_price_cents,
            'sale_price_cents' => (int) $this->sale_price_cents,
            'min_stock' => (int) $this->min_stock,
            'stock_balance' => (int) $this->stock_balance,
            'stock_value_cents' => (int) $this->stock_balance * (int) $this->cost_price_cents,
            'is_active' => (bool) $this->is_active,
            'is_below_min' => (bool) $this->is_active && (int) $this->stock_balance <= (int) $this->min_stock,
            'below_cost_confirmed_by' => $this->below_cost_confirmed_by,
            'below_cost_confirmed_at' => $this->below_cost_confirmed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
