<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $guarded = [];

    protected $casts = ['state' => 'array'];

    public function messages()
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }
}
