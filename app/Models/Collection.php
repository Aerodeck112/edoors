<?php

namespace App\Models;

use App\Models\Concerns\TracksLocalEdits;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class Collection extends Model
{
    use TracksLocalEdits, Translatable;

    protected $guarded = [];

    protected $casts = ['name' => 'array', 'intro' => 'array', 'blocks' => 'array', 'seo' => 'array', 'translation_status' => 'array',
        'source_modified_at' => 'datetime', 'locally_edited_at' => 'datetime'];

    public function products()
    {
        return $this->hasMany(Product::class)->orderBy('sort')->orderBy('id');
    }

    public function cover()
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    public function revisionFields(): array
    {
        return ['name', 'intro', 'blocks', 'usage_note', 'seo', 'status', 'translation_status', 'sort', 'kind'];
    }
}
