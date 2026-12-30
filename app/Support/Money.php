<?php

namespace App\Support;

class Money
{
    /** Bani întregi → «1.700,00 lei» (ro/hu) sau «1,700.00 lei» (en). */
    public static function format(int $bani, ?string $locale = null, string $currency = 'RON'): string
    {
        $locale ??= app()->getLocale();
        [$dec, $th] = $locale === 'en' ? ['.', ','] : ($locale === 'hu' ? [',', ' '] : [',', '.']);
        $label = $currency === 'RON' ? ($locale === 'en' ? 'RON' : 'lei') : $currency;

        return number_format(intdiv($bani, 100), 0, $dec, $th).$dec.str_pad((string) ($bani % 100), 2, '0', STR_PAD_LEFT).' '.$label;
    }

    /** «1.234,50», «1234.5», «1234» → bani. Returnează null dacă nu e un număr valid. */
    public static function parse(?string $s): ?int
    {
        $s = trim((string) $s);
        if ($s === '') {
            return null;
        }
        $s = str_replace([' ', "\u{00A0}", 'lei', 'RON'], '', $s);
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $s)) {
            $s = str_replace(',', '.', str_replace('.', '', $s));
        } else {
            $s = str_replace(',', '.', $s);
        }
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $s)) {
            return null;
        }
        [$int, $frac] = array_pad(explode('.', $s), 2, '0');

        return ((int) $int) * 100 + (int) str_pad($frac, 2, '0');
    }
}
