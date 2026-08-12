<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'context_json',
        'last_intent',
        'last_interaction_at',
    ];

    protected function casts(): array
    {
        return [
            'context_json' => 'array',
            'last_interaction_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
