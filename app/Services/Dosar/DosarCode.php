<?php

namespace App\Services\Dosar;

/**
 * Cod de dosar ANC: „număr/an”, cu segment RD opțional („52316/RD/2024”).
 *
 * Comparația se face după număr + an, ignorând RD. Așa „5231/2024” nu se potrivește cu „52316/2024”.
 */
final class DosarCode
{
    /**
     * @return array{0: string, 1: string}|null [număr, an] sau null dacă formatul nu e valid
     */
    public static function split(string $code): ?array
    {
        if (preg_match('#^\s*(\d{1,6})\s*(?:/\s*[A-Za-z]{1,3}\s*)?/\s*(\d{4})\s*$#', $code, $matches)) {
            return [$matches[1], $matches[2]];
        }

        return null;
    }

    /**
     * Identitatea unui ordin: „număr/an”, fără zerouri inutile și fără litere.
     */
    public static function orderIdentity(string $orderNumber, string $orderYear): string
    {
        $number = preg_replace('/\D/', '', $orderNumber) ?? '';
        $year = preg_replace('/\D/', '', $orderYear) ?? '';

        if ($number === '' || strlen($year) !== 4) {
            return '';
        }

        return $number.'/'.$year;
    }

    /**
     * Adevărat dacă două coduri indică același dosar (același număr și an, RD ignorat).
     */
    public static function matches(string $code, string $expectedNumber, string $expectedYear): bool
    {
        $parts = self::split($code);

        return $parts !== null && $parts[0] === $expectedNumber && $parts[1] === $expectedYear;
    }
}
