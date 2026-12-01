<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Existencia de un producto y aroma en una sucursal. Cambia solo con StockService.
class Stock extends Model
{
    protected $fillable = ['branch_id', 'product_id', 'scent_id', 'option', 'quantity', 'min_stock'];

    protected $casts = [
        'quantity' => 'integer',
        'min_stock' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scent(): BelongsTo
    {
        return $this->belongsTo(Scent::class);
    }

    // Mínimo propio o el global
    public function threshold(): int
    {
        return $this->min_stock ?? (int) config('inventory.low_stock_threshold');
    }

    public function label(): string
    {
        $variant = collect([$this->scent->name, $this->option])->filter()->join(', ');

        return "{$this->product->name} ({$variant}) en {$this->branch->name}";
    }
}
