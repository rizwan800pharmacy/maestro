<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BackupRun extends Model
{
    protected $fillable = ['status', 'destination', 'path', 'size_bytes', 'checksum', 'started_at', 'completed_at', 'error', 'requested_by'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (BackupRun $run) => $run->public_id ??= (string) Str::ulid());
    }
}
