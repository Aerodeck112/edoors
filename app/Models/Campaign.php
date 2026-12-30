<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => 'array', 'enabled' => 'boolean', 'archived' => 'boolean', 'terms_confirmed' => 'boolean',
        'starts_on' => 'date', 'ends_on' => 'date'];

    /** Activă doar dacă e pornită explicit, nearhivată, cu termeni confirmați și în intervalul calendaristic (ora României). */
    public function isActive(?\DateTimeInterface $now = null): bool
    {
        $today = ($now ? \Illuminate\Support\Carbon::instance($now) : now())->timezone('Europe/Bucharest')->toDateString();

        return $this->enabled && ! $this->archived && $this->terms_confirmed
            && $this->starts_on && $this->ends_on
            && $today >= $this->starts_on->toDateString() && $today <= $this->ends_on->toDateString();
    }
}
