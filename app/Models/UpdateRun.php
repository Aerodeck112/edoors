<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateRun extends Model
{
    protected $guarded = [];

    

    protected $casts = ['log' => 'array', 'created_at' => 'datetime'];
}
