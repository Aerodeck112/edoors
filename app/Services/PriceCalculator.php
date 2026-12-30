<?php

namespace App\Services;

use App\Models\Product;
use App\Models\TariffVersion;
use Illuminate\Validation\ValidationException;

/**
 * Motor unic de calcul pentru interfață, PDF, panou și asistent.
 * Toate sumele sunt în bani întregi (1 leu = 100 bani). Nu produce niciodată un total când lipsește un preț.
 */
class PriceCalculator
{
    public const UNKNOWN = 'nu-stiu';

    /** Set de test din pagina publică consultată; se înlocuiește prin panou după confirmarea grilei actuale. */
    public static function defaultRules(): array
    {
        return [
            'montaj_bani_per_buc' => 30000,
            'transport' => [['max_qty' => 5, 'bani' => 20000], ['max_qty' => null, 'bani' => 0]],
            'max_qty' => 200,
            'door_types' => [],   // [{key, label:{ro,hu,en}, price_bani}] — fără prețuri până la confirmare
            'options' => [
                'widths_cm' => [60, 70, 80, 90],
                'opening' => ['stanga', 'dreapta'],
                'frame' => ['fix', 'reglabil'],
                'wall_min_mm' => 60, 'wall_max_mm' => 600,
            ],
            'vat_note' => null,  // TVA neconfirmat: nu se afișează nicio mențiune până la confirmare
        ];
    }

    public function __construct(private ?TariffVersion $tariff = null) {}

    public function tariff(): TariffVersion
    {
        return $this->tariff ??= TariffVersion::active() ?? throw new \RuntimeException('Nu există o versiune de tarif activă.');
    }

    /**
     * @param  array{lines: array<int, array>, montaj?: bool, transport?: bool}  $input
     * @return array{tariff_version:string,currency:string,lines:array,total_bani:?int,needs_consultant:bool,reasons:array,quantity:int,hash:string,input:array}
     */
    public function quote(array $input, bool $staff = false): array
    {
        $tariff = $this->tariff();
        $rules = array_replace_recursive(self::defaultRules(), $tariff->rules ?? []);
        $rules['transport'] = ($tariff->rules['transport'] ?? null) ?: self::defaultRules()['transport'];
        $rules['door_types'] = $tariff->rules['door_types'] ?? [];
        $errors = [];
        $lines = [];
        $reasons = [];
        $qtyTotal = 0;
        $clean = ['lines' => [], 'montaj' => (bool) ($input['montaj'] ?? false), 'transport' => (bool) ($input['transport'] ?? false)];

        $rows = array_values($input['lines'] ?? []);
        if ($rows === []) {
            $errors['lines'] = __('config.err_no_lines');
        }
        if (count($rows) > 30) {
            $errors['lines'] = __('config.err_too_many_lines');
        }
        foreach (array_slice($rows, 0, 30) as $i => $row) {
            $qty = $row['quantity'] ?? null;
            if (! is_numeric($qty) || (int) $qty != $qty || (int) $qty < 1 || (int) $qty > $rules['max_qty']) {
                $errors["lines.$i.quantity"] = __('config.err_quantity', ['max' => $rules['max_qty']]);

                continue;
            }
            $qty = (int) $qty;
            [$label, $unit, $ref] = $this->resolveItem($row, $rules, $errors, $i);
            if ($label === null) {
                continue;
            }
            // Doar din panou: consultantul poate stabili prețul unitar și denumirea liniei într-o ofertă.
            if ($staff && isset($row['unit_bani']) && $row['unit_bani'] !== '' && $row['unit_bani'] !== null) {
                if (! is_numeric($row['unit_bani']) || (int) $row['unit_bani'] < 0 || (int) $row['unit_bani'] > 100000000) {
                    $errors["lines.$i.unit_bani"] = __('config.err_price');

                    continue;
                }
                $unit = (int) $row['unit_bani'];
                $ref['unit_bani'] = $unit;
            }
            if ($staff && ! empty($row['label'])) {
                $label = mb_substr(strip_tags((string) $row['label']), 0, 160);
                $ref['label'] = $label;
            }
            $opts = $this->validateOptions($row, $rules, $errors, $i, $reasons);
            $qtyTotal += $qty;
            $lines[] = ['code' => 'usa', 'label' => $label, 'room' => mb_substr(trim((string) ($row['room'] ?? '')), 0, 60) ?: null,
                'qty' => $qty, 'unit_bani' => $unit, 'total_bani' => $unit === null ? null : $unit * $qty, 'options' => $opts] + $ref;
            if ($unit === null) {
                $reasons['pret'] = __('config.reason_no_price');
            }
            $clean['lines'][] = $ref + ['quantity' => $qty, 'room' => $row['room'] ?? null] + $opts;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        if ($clean['montaj']) {
            $unit = (int) $rules['montaj_bani_per_buc'];
            $lines[] = ['code' => 'montaj', 'label' => __('config.line_montaj'), 'qty' => $qtyTotal, 'unit_bani' => $unit, 'total_bani' => $unit * $qtyTotal];
        }
        if ($clean['transport']) {
            // Transportul se aplică o singură dată pe comandă, după cantitatea totală.
            $fee = 0;
            foreach ($rules['transport'] as $tier) {
                if ($tier['max_qty'] === null || $qtyTotal <= $tier['max_qty']) {
                    $fee = (int) $tier['bani'];
                    break;
                }
            }
            $lines[] = ['code' => 'transport', 'label' => __('config.line_transport'), 'qty' => 1, 'unit_bani' => $fee, 'total_bani' => $fee,
                'free' => $fee === 0];
        }

        $needs = $reasons !== [];
        $total = null;
        if (! isset($reasons['pret'])) {
            $total = array_sum(array_column($lines, 'total_bani'));
        }
        $services = array_sum(array_map(fn ($l) => $l['code'] === 'usa' ? 0 : $l['total_bani'], $lines));
        $result = ['tariff_version' => $tariff->version, 'currency' => $tariff->currency, 'lines' => $lines, 'total_bani' => $total,
            'services_bani' => $services, 'needs_consultant' => $needs, 'reasons' => array_values($reasons), 'quantity' => $qtyTotal, 'input' => $clean];
        $result['hash'] = hash('sha256', json_encode([$result['tariff_version'], $lines, $total]));

        return $result;
    }

    private function resolveItem(array $row, array $rules, array &$errors, int $i): array
    {
        if (! empty($row['product_id'])) {
            $p = Product::published()->find((int) $row['product_id']);
            if (! $p) {
                $errors["lines.$i.product_id"] = __('config.err_product');

                return [null, null, []];
            }

            return [$p->fullName(), $p->price_bani, ['product_id' => $p->id]];
        }
        $key = (string) ($row['type'] ?? '');
        if ($key === self::UNKNOWN || $key === '') {
            return [__('config.type_unknown'), null, ['type' => self::UNKNOWN]];
        }
        foreach ($rules['door_types'] as $t) {
            if ($t['key'] === $key) {
                $label = $t['label'][app()->getLocale()] ?? $t['label']['ro'] ?? $key;

                return [$label, isset($t['price_bani']) ? (int) $t['price_bani'] : null, ['type' => $key]];
            }
        }
        $errors["lines.$i.type"] = __('config.err_type');

        return [null, null, []];
    }

    private function validateOptions(array $row, array $rules, array &$errors, int $i, array &$reasons): array
    {
        $o = $rules['options'];
        $out = [];
        $pick = function (string $field, array $allowed) use ($row, &$errors, $i, &$out, &$reasons) {
            $v = $row[$field] ?? null;
            if ($v === null || $v === '') {
                return;
            }
            if ($v === self::UNKNOWN) {
                $out[$field] = self::UNKNOWN;
                $reasons['detalii'] = __('config.reason_unknown_details');

                return;
            }
            if (! in_array((string) $v, array_map('strval', $allowed), true)) {
                $errors["lines.$i.$field"] = __('config.err_option', ['field' => __('config.f_'.$field)]);

                return;
            }
            $out[$field] = $v;
        };
        $pick('width_cm', $o['widths_cm']);
        $pick('opening', $o['opening']);
        $pick('frame', $o['frame']);
        $pick('glass', ['da', 'nu']);
        $wall = $row['wall_mm'] ?? null;
        if ($wall !== null && $wall !== '') {
            if ($wall === self::UNKNOWN) {
                $out['wall_mm'] = self::UNKNOWN;
                $reasons['detalii'] = __('config.reason_unknown_details');
            } elseif (! is_numeric($wall) || $wall < $o['wall_min_mm'] || $wall > $o['wall_max_mm']) {
                $errors["lines.$i.wall_mm"] = __('config.err_wall', ['min' => $o['wall_min_mm'], 'max' => $o['wall_max_mm']]);
            } else {
                $out['wall_mm'] = (int) $wall;
                // Compatibilitate: tocul fix nu acoperă pereți groși — necesită verificare la măsurători.
                if (($out['frame'] ?? null) === 'fix' && $out['wall_mm'] > 200) {
                    $reasons['compat'] = __('config.reason_frame_wall');
                }
            }
        }
        foreach (['finish'] as $free) {
            if (! empty($row[$free])) {
                $out[$free] = mb_substr(strip_tags((string) $row[$free]), 0, 80);
            }
        }

        return $out;
    }
}
