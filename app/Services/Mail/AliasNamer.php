<?php

namespace App\Services\Mail;

use InvalidArgumentException;
use Normalizer;

/**
 * Generează partea locală a unui alias email din numele clientului.
 *
 * „Vadim Purici” → „vadim.purici”. Diacriticele se transliterează („Ioana Țurcanu” → „ioana.turcanu”).
 * Coliziunile nu se rezolvă aici: se verifică în baza de date, iar sufixul numeric se adaugă acolo.
 */
final class AliasNamer
{
    public const DEFAULT_DOMAIN = 'edocumentare.md';

    /**
     * @throws InvalidArgumentException când numele nu produce o parte locală validă
     */
    public static function localPartFor(string $fullName): string
    {
        $words = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            throw new InvalidArgumentException('Numele clientului este gol.');
        }

        $slugs = array_values(array_filter(array_map(self::slugify(...), $words)));

        if ($slugs === []) {
            throw new InvalidArgumentException('Numele nu conține litere latine după transliterare.');
        }

        $localPart = count($slugs) === 1
            ? $slugs[0]
            : $slugs[0].'.'.$slugs[count($slugs) - 1];

        return $localPart;
    }

    public static function addressFor(string $fullName, string $domain = self::DEFAULT_DOMAIN): string
    {
        return self::localPartFor($fullName).'@'.$domain;
    }

    /**
     * Transliterează un cuvânt în a-z0-9 și cratimă. Ignoră apostrofurile și alte caractere.
     */
    private static function slugify(string $word): string
    {
        $lowercase = strtr(mb_strtolower($word, 'UTF-8'), [
            'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
        ]);

        // Diacriticele rămase (é, ü…) devin litere de bază; restul (alfabete non-latine) se elimină.
        $decomposed = Normalizer::normalize($lowercase, Normalizer::FORM_D) ?: $lowercase;
        $withoutMarks = (string) preg_replace('/\p{Mn}+/u', '', $decomposed);

        return trim((string) preg_replace('/[^a-z0-9-]+/', '', $withoutMarks), '-');
    }
}
