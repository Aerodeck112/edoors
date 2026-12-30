<?php

namespace App\Models;

use App\Models\Concerns\TracksLocalEdits;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use TracksLocalEdits, Translatable;

    protected $guarded = [];

    protected $casts = ['title' => 'array', 'blocks' => 'array', 'seo' => 'array', 'translation_status' => 'array',
        'legal_review' => 'boolean', 'source_modified_at' => 'datetime', 'locally_edited_at' => 'datetime'];

    public function blocksFor(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $b = $this->blocks ?? [];

        return ($this->hasTranslation($locale) ? ($b[$locale] ?? null) : null) ?? $b['ro'] ?? [];
    }

    public function revisionFields(): array
    {
        return ['title', 'blocks', 'status', 'seo', 'translation_status', 'template', 'legal_review'];
    }
}
