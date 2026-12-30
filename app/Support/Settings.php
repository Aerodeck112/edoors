<?php

namespace App\Support;

use App\Models\Setting;

class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = Setting::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                self::$cache = [];
            }
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** Date de contact: valorile din panou au prioritate față de cele observate pe site-ul vechi. */
    public static function contact(?string $key = null): mixed
    {
        $c = array_merge(config('edoors.contact_defaults'), (array) self::get('contact', []));

        return $key ? ($c[$key] ?? null) : $c;
    }

    public static function leadStatuses(): array
    {
        return self::get('lead_statuses', [
            ['key' => 'noua', 'label' => 'Nouă'], ['key' => 'contactata', 'label' => 'Contactată'],
            ['key' => 'masuratori', 'label' => 'Măsurători'], ['key' => 'ofertata', 'label' => 'Ofertată'],
            ['key' => 'castigata', 'label' => 'Câștigată', 'final' => 'won'], ['key' => 'pierduta', 'label' => 'Pierdută', 'final' => 'lost'],
        ]);
    }
}
