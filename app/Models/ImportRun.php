<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    

    protected $casts = ['stats' => 'array', 'errors' => 'array', 'created_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
}
