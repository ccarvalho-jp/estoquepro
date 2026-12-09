<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $fillable = ['product_id', 'user_id', 'type', 'quantity', 'reason', 'reversal_of_id', 'balance_after', 'created_at'];
    protected function casts(): array { return ['created_at' => 'datetime', 'quantity' => 'integer', 'balance_after' => 'integer']; }
    public function product() { return $this->belongsTo(Product::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function reversalOf() { return $this->belongsTo(self::class, 'reversal_of_id'); }
    public function reversal() { return $this->hasOne(self::class, 'reversal_of_id'); }
}
