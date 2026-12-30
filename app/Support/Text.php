<?php

namespace App\Support;

class Text
{
    private const MAP = ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't', 'á' => 'a', 'é' => 'e', 'í' => 'i',
        'ó' => 'o', 'ö' => 'o', 'ő' => 'o', 'ú' => 'u', 'ü' => 'u', 'ű' => 'u', 'ä' => 'a', 'ß' => 'ss', '×' => 'x'];

    /** Minuscule, fără diacritice (RO/HU), doar litere/cifre separate prin spațiu. */
    public static function normalize(?string $s): string
    {
        $s = mb_strtolower(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8');
        $s = strtr($s, self::MAP);
        $s = preg_replace('/[^a-z0-9]+/u', ' ', $s) ?? '';

        return trim($s);
    }

    /** @return string[] termeni unici, minimum 2 caractere */
    public static function terms(?string $s): array
    {
        return array_values(array_unique(array_filter(explode(' ', self::normalize($s)), fn ($t) => strlen($t) >= 2)));
    }

    public static function plain(?string $html): string
    {
        $t = preg_replace('#<(br|/p|/li|/h[1-6]|/tr|/div)\b[^>]*>#i', "\n", (string) $html);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace('/[ \t\x{00A0}]+/u', ' ', $t);

        return trim(preg_replace('/\s*\n\s*/', "\n", $t));
    }

    /** Normalizare doar pentru spațiere, folosită la compararea conținutului sursă/import. */
    public static function squash(?string $s): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $s));
    }

    /** Elimină telefoane și e-mailuri dintr-un text (anonimizare întrebări asistent). */
    public static function redact(string $s): string
    {
        $s = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu', '[e-mail]', $s);

        return preg_replace('/(?<!\w)(\+?\d[\d\s().-]{7,}\d)(?!\w)/u', '[telefon]', $s);
    }

    /** Protecție la injecție de formule în CSV (Excel/Sheets). */
    public static function csvSafe(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
