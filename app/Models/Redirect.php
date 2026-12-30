<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $guarded = [];

    

    protected $casts = ['created_at' => 'datetime'];
}
