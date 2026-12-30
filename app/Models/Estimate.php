<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estimate extends Model
{
    protected $guarded = [];

    protected $casts = ['input' => 'array', 'lines' => 'array', 'assumptions' => 'array', 'needs_consultant' => 'boolean',
        'is_anonymous' => 'boolean', 'valid_until' => 'date', 'sent_at' => 'datetime'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function tariff()
    {
        return $this->belongsTo(TariffVersion::class, 'tariff_version_id');
    }

    public function revisionsChain()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
