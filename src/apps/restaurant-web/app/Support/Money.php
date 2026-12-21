<?php

namespace App\Support;

/**
 * Conversión exacta entre importes decimales y centavos enteros.
 *
 * Centraliza la aritmética monetaria para no duplicarla en servicios,
 * seeders ni comandos, y evita operar con coma flotante.
 */
final class Money
{
    public static function toCents(string $amount): int
    {
        $normalized = trim($amount);
        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '+-');
        [$units, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
        $cents = ((int) $units * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$cents : $cents;
    }

    public static function fromCents(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
