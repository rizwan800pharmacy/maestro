<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConversationPin extends Model
{
    protected $fillable = [
        'user_id', 'conversation_id', 'expires_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
}
