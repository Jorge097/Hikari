<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pendiente = 'pendiente';
    case AnticipoPagado = 'anticipo_pagado';
    case Pagado = 'pagado';
    case EnProduccion = 'en_produccion';
    case ListoParaRecoger = 'listo_para_recoger';
    case Enviado = 'enviado';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';
    case Reembolsado = 'reembolsado';

    public function getLabel(): string
    {
        return match ($this) {
            self::AnticipoPagado => 'Anticipo pagado',
            self::EnProduccion => 'En producción',
            self::ListoParaRecoger => 'Listo para recoger',
            default => ucfirst($this->value),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente, self::AnticipoPagado => 'warning',
            self::Pagado, self::ListoParaRecoger => 'success',
            self::EnProduccion => 'primary',
            self::Enviado, self::Entregado => 'info',
            self::Cancelado, self::Reembolsado => 'danger',
        };
    }

    // Cambios que se pueden hacer a mano desde el panel
    public function transitions(): array
    {
        return match ($this) {
            self::Pendiente => [self::AnticipoPagado, self::Pagado, self::Cancelado],
            self::AnticipoPagado => [self::Pagado, self::EnProduccion, self::Cancelado],
            self::Pagado => [self::EnProduccion, self::ListoParaRecoger, self::Cancelado, self::Reembolsado],
            self::EnProduccion => [self::ListoParaRecoger, self::Enviado],
            self::ListoParaRecoger, self::Enviado => [self::Entregado],
            default => [],
        };
    }

    // Pedidos de WhatsApp: se pueden entregar y cobrar después ("por cobrar")
    public function creditTransitions(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnProduccion, self::ListoParaRecoger, self::Entregado],
            self::AnticipoPagado => [self::ListoParaRecoger, self::Entregado],
            default => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return $to === $this || in_array($to, $this->transitions(), true);
    }

    // Cerrados: no admiten factura ni cambios
    public function isClosed(): bool
    {
        return in_array($this, [self::Cancelado, self::Reembolsado], true);
    }
}
