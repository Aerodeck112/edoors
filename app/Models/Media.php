<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use Translatable;

    protected $table = 'media';

    protected $guarded = [];

    protected $casts = ['alt' => 'array', 'variants' => 'array'];

    public function url(): string
    {
        return asset('media/'.$this->path);
    }

    public function variantUrl(int $width): string
    {
        $v = $this->variants[(string) $width] ?? null;

        return $v ? asset('media/'.$v) : $this->url();
    }

    public function srcset(): string
    {
        $out = [];
        foreach ($this->variants ?? [] as $w => $p) {
            $out[] = asset('media/'.$p).' '.$w.'w';
        }

        return implode(', ', $out);
    }

    /** Imaginea servită implicit: cea mai mare variantă WebP generată sau originalul. */
    public function best(int $max = 1280): string
    {
        $best = null;
        foreach ($this->variants ?? [] as $w => $p) {
            if ((int) $w <= $max) {
                $best = $p;
            }
        }

        return $best ? asset('media/'.$best) : $this->url();
    }

    public function altText(?string $fallback = null): string
    {
        return (string) ($this->tr('alt') ?: $fallback ?: '');
    }
}
