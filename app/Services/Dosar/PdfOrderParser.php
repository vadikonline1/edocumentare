<?php

namespace App\Services\Dosar;

use DateTime;

/**
 * Parsare text extras din PDF-urile ordinelor ANC.
 *
 * Port din pluginul WordPress verificare-stadiu-dosar (includes/class-vsd-pdf-parser.php).
 * Fără dependențe de framework: textul se primește deja extras dintr-un PDF.
 *
 * @phpstan-type DosarEntry array{tip: string, cod: string, copii_minori: int, source_line: string, line_num: int}
 * @phpstan-type ParsedOrder array{nr_ordin: ?string, ordin_date: ?string, entries: list<DosarEntry>}
 */
final class PdfOrderParser
{
    private const DOSAR_NUMBER_PATTERN = '(\d{1,6}\s*(?:\/\s*[A-Z]{1,3}\s*)?\/\s*\d{4})';

    /**
     * Extrage numărul ordinului, de tip 1234/P.
     */
    public static function extractNrOrdin(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return null;
        }

        $patterns = [
            '#\bORDINUL\s+NR\.?\s*(\d{1,6})\s*/\s*P\b#iu',
            '#\bORDIN\s+NR\.?\s*(\d{1,6})\s*/\s*P\b#iu',
            '#\bO\s*R\s*D\s*I\s*N(?:U\s*L)?\.?\s*(?:NR\.?)?\s*(\d{1,6})\s*/\s*P\b#iu',
            '#(?:^|\s)(\d{1,6})\s*/\s*P\b#iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $number = ltrim($matches[1], '0');

                return ($number === '' ? '0' : $number).'/P';
            }
        }

        return null;
    }

    /**
     * Prima dată dd.mm.yyyy valabilă din text.
     */
    public static function extractOrdinDate(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return null;
        }

        if (preg_match('/\b(\d{2}\.\d{2}\.\d{4})\b/u', $text, $matches)) {
            $date = DateTime::createFromFormat('d.m.Y', $matches[1]);

            if ($date !== false && $date->format('d.m.Y') === $matches[1]) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Data din numele fișierului, în format dd.mm.yyyy sau „din dd.mm.yyyy”.
     */
    public static function extractDateFromFilename(string $filename): ?string
    {
        if (preg_match('/(\d{2}[.\-_]\d{2}[.\-_]\d{4})/', $filename, $matches)) {
            $normalized = str_replace(['-', '_'], '.', $matches[1]);
            $date = DateTime::createFromFormat('d.m.Y', $normalized);

            if ($date !== false && $date->format('d.m.Y') === $normalized) {
                return $normalized;
            }
        }

        if (preg_match('/din[._\-]?(\d{1,2})[._\-](\d{1,2})[._\-](\d{4})/i', $filename, $matches)) {
            return sprintf('%02d.%02d.%04d', (int) $matches[1], (int) $matches[2], (int) $matches[3]);
        }

        return null;
    }

    /**
     * Convertește dd.mm.yyyy în Y-m-d. Null dacă data nu e validă.
     */
    public static function toDbDate(?string $dmy): ?string
    {
        if ($dmy === null || trim($dmy) === '') {
            return null;
        }

        $trimmed = trim($dmy);
        $date = DateTime::createFromFormat('d.m.Y', $trimmed);

        if ($date === false || $date->format('d.m.Y') !== $trimmed) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    /**
     * Extrage dosarele din linii. Acceptă formatul „(123/2022)” cu „Copii minori” și „cod RD: 123/2022”.
     *
     * @return list<DosarEntry>
     */
    public static function extractEntries(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }

        $entries = [];
        $lines = preg_split('/\r\n|\n|\r/', $text) ?: [];

        foreach ($lines as $index => $rawLine) {
            $line = trim($rawLine);

            if ($line === '') {
                continue;
            }

            if (preg_match_all('/cod\s*RD\s*:\s*(\d{1,6}\/\d{4})/iu', $line, $codMatches, PREG_SET_ORDER)) {
                foreach ($codMatches as $match) {
                    $entries[] = [
                        'tip' => 'cod_rd_unic',
                        'cod' => $match[1],
                        'copii_minori' => 0,
                        'source_line' => $line,
                        'line_num' => $index + 1,
                    ];
                }

                continue;
            }

            $patterns = [
                '/^\s*\d+\.\s*\(\s*'.self::DOSAR_NUMBER_PATTERN.'\s*\)[\.;]?\s*(?:Copii\s+minori:\s*(\d+))?/iu',
                '/\(?\s*'.self::DOSAR_NUMBER_PATTERN.'\s*\)?[\.\s]*Copii\s+minori\s*:\s*(\d+)/iu',
                '/^\s*\d+\.\s*\(?\s*'.self::DOSAR_NUMBER_PATTERN.'\s*\)?/iu',
                '/\(dosar\s+nr:\s*'.self::DOSAR_NUMBER_PATTERN.'\s*\)/iu',
            ];

            foreach ($patterns as $pattern) {
                if (! preg_match_all($pattern, $line, $matches, PREG_SET_ORDER)) {
                    continue;
                }

                foreach ($matches as $match) {
                    // „52316 / RD / 2024” devine „52316/RD/2024”.
                    $entries[] = [
                        'tip' => 'copii_minori',
                        'cod' => (string) preg_replace('/\s+/', '', $match[1]),
                        'copii_minori' => isset($match[2]) && is_numeric(trim($match[2])) ? (int) $match[2] : 0,
                        'source_line' => $line,
                        'line_num' => $index + 1,
                    ];
                }

                break;
            }
        }

        return self::deduplicateByCode($entries);
    }

    /**
     * Parsare completă: număr ordin, dată (din text sau din numele fișierului) și dosare.
     *
     * @return ParsedOrder
     */
    public static function parse(string $text, string $filename = ''): array
    {
        $date = self::extractOrdinDate($text);

        if ($date === null && $filename !== '') {
            $date = self::extractDateFromFilename(basename($filename));
        }

        return [
            'nr_ordin' => self::extractNrOrdin($text),
            'ordin_date' => $date,
            'entries' => self::extractEntries($text),
        ];
    }

    /**
     * @param  list<DosarEntry>  $entries
     * @return list<DosarEntry>
     */
    private static function deduplicateByCode(array $entries): array
    {
        $seen = [];
        $unique = [];

        foreach ($entries as $entry) {
            if (isset($seen[$entry['cod']])) {
                continue;
            }

            $seen[$entry['cod']] = true;
            $unique[] = $entry;
        }

        return $unique;
    }
}
