<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UrlEntry extends Model
{
    protected $guarded = [];

    protected $casts = ['indexable' => 'boolean', 'in_sitemap' => 'boolean', 'errors' => 'array', 'google' => 'array',
        'lastmod' => 'datetime', 'checked_at' => 'datetime'];

    public function subject()
    {
        return $this->morphTo();
    }

    public function publicUrl(): string
    {
        return \App\Support\Urls::path($this->path, $this->locale);
    }
}
