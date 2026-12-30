<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KbDocument extends Model
{
    protected $guarded = [];

    protected $casts = ['valid_from' => 'date', 'valid_until' => 'date', 'approved_at' => 'datetime', 'indexed_at' => 'datetime',
        'show_in_faq' => 'boolean'];

    public function chunks()
    {
        return $this->hasMany(KbChunk::class);
    }

    /** Publicabil către asistent: aprobat, public și în perioada de valabilitate. */
    public function isServable(): bool
    {
        $today = now()->toDateString();

        return $this->status === 'aprobat' && $this->visibility === 'public'
            && (! $this->valid_from || $this->valid_from->toDateString() <= $today)
            && (! $this->valid_until || $this->valid_until->toDateString() >= $today);
    }
}
