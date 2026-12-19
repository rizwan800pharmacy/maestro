<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = ['key', 'channel', 'locale', 'version', 'status', 'subject', 'body', 'variables'];

    protected function casts(): array
    {
        return ['variables' => 'array'];
    }
}
