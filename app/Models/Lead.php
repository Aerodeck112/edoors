<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = [];

    protected $casts = ['selection' => 'array', 'attribution' => 'array', 'consent_request' => 'boolean', 'consent_marketing' => 'boolean',
        'next_contact_at' => 'datetime', 'first_response_at' => 'datetime', 'submitted_at' => 'datetime', 'anonymized_at' => 'datetime'];

    public function events()
    {
        return $this->hasMany(LeadEvent::class)->orderByDesc('id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function estimate()
    {
        return $this->belongsTo(Estimate::class);
    }

    public function estimates()
    {
        return $this->hasMany(Estimate::class);
    }

    public function outbox()
    {
        return $this->hasMany(NotificationOutbox::class);
    }

    public function log(string $type, array $data = [], ?int $userId = null): void
    {
        $this->events()->create(['type' => $type, 'data' => $data, 'user_id' => $userId, 'created_at' => now()]);
    }
}
