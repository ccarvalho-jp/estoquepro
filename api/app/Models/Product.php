<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Product extends Model
{
    use HasFactory;
    protected $fillable = ['sku', 'name', 'category_id', 'supplier_id', 'cost_price_cents', 'sale_price_cents', 'min_stock', 'stock_balance', 'is_active', 'below_cost_confirmed_by', 'below_cost_confirmed_at'];
    protected function casts(): array { return ['cost_price_cents' => 'integer', 'sale_price_cents' => 'integer', 'min_stock' => 'integer', 'stock_balance' => 'integer', 'is_active' => 'boolean', 'below_cost_confirmed_at' => 'datetime']; }
    public function category() { return $this->belongsTo(Category::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function movements() { return $this->hasMany(StockMovement::class); }

    /**
     * Produtos ativos em alerta: saldo menor ou igual ao estoque mínimo (RN2.5).
     */
    public function scopeBelowMinimum($query)
    {
        return $query->where('is_active', true)
            ->whereColumn('stock_balance', '<=', 'min_stock');
    }
}
