<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'tracks_stock',
        'aroma',
        'size',
        'option_label',
        'option_values',
        'presentation',
        'is_seasonal',
        'is_active',
        'image',
        'sort',
    ];

    protected $casts = [
        'is_seasonal' => 'boolean',
        'is_active' => 'boolean',
        'tracks_stock' => 'boolean',
        'option_values' => 'array',
    ];

    protected $attributes = [
        'tracks_stock' => true,
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    // Existencias del producto en sucursales activas
    private static function activeStocks(): Builder
    {
        return Stock::query()
            ->whereColumn('stocks.product_id', 'products.id')
            // La relación incluye borradas; aquí se excluyen
            ->whereHas('branch', fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at'));
    }

    // Debajo de su mínimo (o del global); incluye agotadas
    private static function lowCondition(): string
    {
        return 'stocks.quantity < coalesce(stocks.min_stock, '.(int) config('inventory.low_stock_threshold').')';
    }

    public static function availableStockQuery(): Builder
    {
        return self::activeStocks()->selectRaw('coalesce(sum(quantity), 0)');
    }

    // Stock disponible (suma) y combinaciones aroma x sucursal bajas
    public function scopeWithAvailableStock(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('products.*');
        }

        return $query->addSelect([
            'stock_available' => self::availableStockQuery(),
            'low_stock_count' => self::activeStocks()->selectRaw('count(*)')->whereRaw(self::lowCondition()),
        ]);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('tracks_stock', true)
            ->whereExists(self::activeStocks()->whereRaw(self::lowCondition()));
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('tracks_stock', true)
            ->whereExists(self::activeStocks()->where('stocks.quantity', 0));
    }

    // Con existencia en ese local (cualquier aroma o color)
    public function scopeInStockAt(Builder $query, int $branchId): Builder
    {
        return $query->where('tracks_stock', true)
            ->whereHas('stocks', fn (Builder $stock) => $stock->where('branch_id', $branchId)->where('quantity', '>', 0));
    }

    // Combinaciones con existencia en locales activos, sin cantidades (página pública)
    public function inStockCombos(): array
    {
        if (! $this->tracks_stock) {
            return [];
        }

        return Stock::publicAvailability($this->id);
    }

    public function availableStock(): int
    {
        return (int) self::query()->whereKey($this->getKey())->withAvailableStock()->value('stock_available');
    }

    public function sizes()
    {
        return $this->belongsToMany(Size::class)->withTimestamps();
    }

    public function isImperial()
    {
        return $this->category && $this->category->name === 'IsImperial';
    }

    // Igual que ProductDetail.jsx: solo esta categoría elige tamaño
    public function hasSizeOptions(): bool
    {
        return $this->category?->slug === 'Luminaria Imperial';
    }

    // Precio en centavos con el extra del tamaño elegido
    public function unitPriceCents(?string $size): int
    {
        $extra = $this->hasSizeOptions()
            ? (float) (Size::where('name', $size)->value('extra_price') ?? 0)
            : 0;

        return (int) round(((float) $this->price + $extra) * 100);
    }

    // Aromas propios del producto (p. ej. una colección); vacío = todos los activos
    public function scents(): BelongsToMany
    {
        return $this->belongsToMany(Scent::class)->withTimestamps();
    }

    /** @return Collection<int, string> */
    public function availableScents(): Collection
    {
        $own = $this->scents->where('is_active', true)->sortBy('name')->pluck('name')->values();

        return $own->isNotEmpty() ? $own : Scent::where('is_active', true)->orderBy('name')->pluck('name');
    }

    // Colores propios del producto; vacío = todos los activos
    public function colors(): BelongsToMany
    {
        return $this->belongsToMany(Color::class)->withTimestamps();
    }

    /** @return Collection<int, string> */
    public function availableColors(): Collection
    {
        $own = $this->colors->where('is_active', true)->sortBy('name')->pluck('name')->values();

        return $own->isNotEmpty() ? $own : Color::where('is_active', true)->orderBy('name')->pluck('name');
    }

    // Otra opción capturada a mano (p. ej. Etiqueta) va en lugar del color
    private function hasCustomOption(): bool
    {
        return filled($this->option_label) && $this->customOptionValues() !== [];
    }

    private function customOptionValues(): array
    {
        return array_values(array_filter(array_map('trim', (array) $this->option_values), 'strlen'));
    }

    // Qué elige el cliente además del aroma: Color, o la opción propia
    public function optionName(): ?string
    {
        if ($this->hasCustomOption()) {
            return trim($this->option_label);
        }

        return $this->optionValues() !== [] ? 'Color' : null;
    }

    public function optionValues(): array
    {
        return $this->hasCustomOption() ? $this->customOptionValues() : $this->availableColors()->all();
    }

    public function hasOption(): bool
    {
        return $this->optionName() !== null;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
