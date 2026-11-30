<?php

namespace App\Support;

// Datos del cliente en correos Markdown: sin enlaces, negritas ni columnas inyectadas
class Markdown
{
    public static function escape(mixed $value): string
    {
        $text = preg_replace('/\s+/u', ' ', trim((string) $value));

        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', $text);
    }
}
