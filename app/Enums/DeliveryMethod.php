<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DeliveryMethod: string implements HasLabel
{
    case Recoger = 'recoger';
    case Domicilio = 'domicilio';
    case Nacional = 'nacional';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recoger => 'Recoger en local',
            self::Domicilio => 'Domicilio local',
            self::Nacional => 'Envío nacional',
        };
    }

    // Tarifa configurada en centavos (0 = no se cobra en línea)
    public function rateCents(): int
    {
        return match ($this) {
            self::Recoger => 0,
            self::Domicilio => (int) config('hikari.shipping_local_cents'),
            self::Nacional => (int) config('hikari.shipping_national_cents'),
        };
    }

    public function needsAddress(): bool
    {
        return $this !== self::Recoger;
    }

    // Nacional sin tarifa: se registra sin cobrar y Hikari cotiza el envío
    public function quotedLater(): bool
    {
        return $this === self::Nacional && $this->rateCents() === 0;
    }

    // CP de Torreón, Gómez Palacio o Lerdo (rangos en config)
    public static function isLocalPostalCode(?string $postalCode): bool
    {
        $cp = (int) $postalCode;

        foreach (explode(',', (string) config('hikari.local_postal_codes')) as $range) {
            [$from, $to] = array_map('intval', explode('-', trim($range)) + [1 => $range]);

            if ($cp >= $from && $cp <= $to) {
                return true;
            }
        }

        return false;
    }

    // Costo de envío para este subtotal, o null si no se puede pagar en línea
    public function shippingCents(int $subtotalCents): ?int
    {
        if ($this === self::Recoger || $this->quotedLater()) {
            return 0;
        }

        $freeFrom = (int) config('hikari.free_shipping_from_cents');

        if ($freeFrom > 0 && $subtotalCents >= $freeFrom) {
            return 0;
        }

        // Sin tarifa nunca se cobra $0: se cotiza por WhatsApp
        return $this->rateCents() > 0 ? $this->rateCents() : null;
    }
}
