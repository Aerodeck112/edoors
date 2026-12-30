<?php

namespace App\Models\Concerns;

/**
 * Câmpuri JSON pe limbă: {"ro": "...", "hu": "...", "en": "..."}.
 * Româna este sursa; lipsa unei traduceri întoarce valoarea românească (pagina devine atunci noindex).
 */
trait Translatable
{
    public function tr(string $field, ?string $locale = null, bool $fallback = true): mixed
    {
        $locale ??= app()->getLocale();
        $value = $this->getAttribute($field);
        if (! is_array($value)) {
            return $value;
        }
        $v = $value[$locale] ?? null;
        if (($v === null || $v === '' || $v === []) && $fallback) {
            $v = $value[config('edoors.default_locale')] ?? null;
        }

        return $v;
    }

    public function hasTranslation(string $locale): bool
    {
        if ($locale === config('edoors.default_locale')) {
            return true;
        }

        return ($this->translation_status[$locale] ?? null) === 'aprobat';
    }

    public function translationState(string $locale): string
    {
        return $locale === config('edoors.default_locale') ? 'sursa' : ($this->translation_status[$locale] ?? 'lipsa');
    }
}
