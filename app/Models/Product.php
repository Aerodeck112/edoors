<?php

namespace App\Models;

use App\Models\Concerns\TracksLocalEdits;
use App\Models\Concerns\Translatable;
use App\Support\Text;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use TracksLocalEdits, Translatable;

    protected $guarded = [];

    protected $casts = ['name' => 'array', 'subtitle' => 'array', 'description' => 'array', 'specs' => 'array', 'seo' => 'array',
        'translation_status' => 'array', 'has_glass' => 'boolean', 'configurable' => 'boolean',
        'source_modified_at' => 'datetime', 'locally_edited_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            $p->search_text = Text::normalize(implode(' ', array_filter([
                implode(' ', (array) $p->name), implode(' ', (array) $p->subtitle), $p->family, $p->finish,
                strip_tags((string) ($p->description['ro'] ?? '')),
            ])));
        });
    }

    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }

    public function mainMedia()
    {
        return $this->belongsTo(Media::class, 'main_media_id');
    }

    public function media()
    {
        return $this->belongsToMany(Media::class, 'product_media')->withPivot(['role', 'label', 'sort'])->orderBy('product_media.sort');
    }

    public function accessories()
    {
        return $this->belongsToMany(self::class, 'product_accessory', 'product_id', 'accessory_id');
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function fullName(?string $locale = null): string
    {
        return trim($this->tr('name', $locale).' '.($this->tr('subtitle', $locale) ?? ''));
    }

    public function priceLabel(): string
    {
        return $this->price_bani === null ? __('site.ask_price') : \App\Support\Money::format($this->price_bani);
    }

    public function revisionFields(): array
    {
        return ['name', 'subtitle', 'family', 'finish', 'type', 'has_glass', 'description', 'specs', 'price_bani', 'configurable',
            'status', 'seo', 'translation_status', 'sort', 'collection_id', 'main_media_id'];
    }
}
