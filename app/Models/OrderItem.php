<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'product_name', 'scent', 'size', 'option', 'option_label', 'quantity', 'unit_price_cents',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Importe de la partida
        static::saving(function (OrderItem $item) {
            $item->total_cents = $item->quantity * $item->unit_price_cents;
        });
    }

    // "Aroma: Canela · Color: Rosa · Tamaño: Grande" para correos
    public function details(): string
    {
        return collect([
            'Aroma' => $this->scent,
            $this->option_label ?: 'Opción' => $this->option,
            'Tamaño' => $this->size,
        ])->filter(fn ($value) => filled($value))
            ->map(fn ($value, $label) => "{$label}: {$value}")
            ->join(' · ');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
