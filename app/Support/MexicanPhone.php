<?php

namespace App\Support;

// Teléfono mexicano de 10 dígitos: "871 781 1541" y enlace wa.me
final class MexicanPhone
{
    private function __construct(public readonly string $digits) {}

    public static function parse(?string $value): ?self
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        // Acepta con lada de país (52) o sin ella
        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) === 10 ? new self($digits) : null;
    }

    public function display(): string
    {
        return substr($this->digits, 0, 3).' '.substr($this->digits, 3, 3).' '.substr($this->digits, 6);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/52'.$this->digits;
    }
}
