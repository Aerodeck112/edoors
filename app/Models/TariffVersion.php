<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TariffVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['rules' => 'array', 'valid_from' => 'date', 'valid_until' => 'date', 'confirmed_by_owner' => 'boolean'];

    public static function active(): ?self
    {
        return static::where('status', 'active')->orderByDesc('id')->first();
    }
}
