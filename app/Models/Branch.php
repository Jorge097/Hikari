<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'street', 'exterior_number', 'interior_number', 'neighborhood',
        'city', 'state', 'postal_code', 'references', 'host_business', 'google_maps_url',
        'opening_hours', 'phone', 'is_active', 'is_main',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_main' => 'boolean',
        'opening_hours' => 'array',
    ];

    public const DAYS = [
        'lunes' => 'Lunes', 'martes' => 'Martes', 'miercoles' => 'Miércoles', 'jueves' => 'Jueves',
        'viernes' => 'Viernes', 'sabado' => 'Sábado', 'domingo' => 'Domingo',
    ];

    // Horario por día; los no listados = Cerrado
    public function weeklyHours(): array
    {
        $week = array_fill_keys(array_keys(self::DAYS), 'Cerrado');

        foreach ($this->opening_hours ?? [] as $slot) {
            foreach ($slot['days'] ?? [] as $day) {
                if (isset($week[$day])) {
                    $week[$day] = ($slot['opens'] ?? '?').' a '.($slot['closes'] ?? '?');
                }
            }
        }

        return $week;
    }

    private const SHORT_DAYS = [
        'lunes' => 'Lun', 'martes' => 'Mar', 'miercoles' => 'Mié', 'jueves' => 'Jue',
        'viernes' => 'Vie', 'sabado' => 'Sáb', 'domingo' => 'Dom',
    ];

    // Horario compacto: [['days' => 'Mar – Vie', 'hours' => '11:00 a 18:00'], ...] + días cerrados
    public function hoursSummary(): array
    {
        $groups = [];
        $closed = [];

        foreach ($this->weeklyHours() as $day => $hours) {
            if ($hours === 'Cerrado') {
                $closed[] = self::SHORT_DAYS[$day];

                continue;
            }

            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['hours'] === $hours && $groups[$last]['next'] === $day) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'hours' => $hours];
            }

            $keys = array_keys(self::DAYS);
            $groups[array_key_last($groups)]['next'] = $keys[array_search($day, $keys) + 1] ?? null;
        }

        $rows = array_map(fn ($g) => [
            'days' => $g['from'] === $g['to']
                ? self::SHORT_DAYS[$g['from']]
                : self::SHORT_DAYS[$g['from']].' – '.self::SHORT_DAYS[$g['to']],
            'hours' => $g['hours'],
        ], $groups);

        if ($closed) {
            $rows[] = ['days' => implode(' y ', $closed), 'hours' => 'Cerrado'];
        }

        return $rows;
    }

    protected static function booted(): void
    {
        // Solo una principal
        static::saved(function (Branch $branch) {
            if ($branch->is_main) {
                static::query()->whereKeyNot($branch->getKey())->where('is_main', true)->update(['is_main' => false]);
            }
        });
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public static function main(): ?self
    {
        return static::query()->where('is_main', true)->where('is_active', true)->first();
    }

    // Motivo por el que no se puede borrar, o null
    public function deletionBlocker(): ?string
    {
        if ($this->stocks()->where('quantity', '>', 0)->exists()) {
            return 'Tiene productos con existencias. Pásalas a 0 o desactiva la sucursal.';
        }

        return null;
    }

    public function fullAddress(): string
    {
        // "int. 4" si es número; "Local 6" se deja tal cual
        $interior = $this->interior_number;
        $interior = $interior ? (ctype_digit($interior) ? ' int. '.$interior : ' '.$interior) : '';
        $number = trim(($this->exterior_number ?? '').$interior);

        return collect([trim($this->street.' '.$number), $this->neighborhood, $this->city, $this->state, 'C.P. '.$this->postal_code])
            ->filter()
            ->implode(', ');
    }
}
