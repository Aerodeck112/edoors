<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentRevision extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    public function subject()
    {
        return $this->morphTo();
    }
}
