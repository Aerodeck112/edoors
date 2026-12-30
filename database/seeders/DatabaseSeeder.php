<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\TariffVersion;
use App\Services\PriceCalculator;
use App\Support\Settings;
use Illuminate\Database\Seeder;

/** Date inițiale idempotente: setări, tariful de test din specificație și arhiva campaniei de Crăciun 2026. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['assistant_enabled' => true, 'assistant_name' => config('edoors.brand.assistant_name'), 'ui_translation_approved' => ['hu' => false, 'en' => false]] as $k => $v) {
            if (Settings::get($k) === null) {
                Settings::set($k, $v);
            }
        }
        // Set de test (montaj 300 lei/ușă; transport 200 lei pentru 1–5 uși, gratuit de la 6). Neconfirmat de proprietar.
        TariffVersion::firstOrCreate(['version' => '2027.01-test'], [
            'currency' => 'RON', 'rules' => PriceCalculator::defaultRules(), 'status' => 'active', 'valid_from' => '2027-01-01',
            'notes' => 'Valori de test din pagina publică consultată. De confirmat înainte de publicare.', 'confirmed_by_owner' => false,
        ]);
        // Campania de Crăciun 2026 se păstrează doar ca arhivă, cu termenii ei; nu se reactivează automat.
        Campaign::firstOrCreate(['key' => 'craciun-2026'], [
            'name' => 'Campania de Crăciun eDoors 2026', 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-31',
            'enabled' => false, 'archived' => true, 'terms_confirmed' => false,
            'content' => ['ro' => ['banner' => 'Campania de Crăciun eDoors: reduceri de 3%, 4% sau 5% și +2% pentru selfie în showroom.'],
                'hu' => ['banner' => 'eDoors karácsonyi kampány: 3%, 4% vagy 5% kedvezmény és +2% a bemutatótermi szelfiért.'],
            ],
            'terms' => 'Reduceri de 3%, 4% sau 5% și +2% pentru selfie în showroom, valabile 7–31 decembrie 2026 (sursa: modulul edoors-christmas, arhivă de referință). Termenii compleți se confirmă de proprietar înainte de orice reutilizare.',
        ]);
    }
}
