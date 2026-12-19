<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagePublication extends Model
{
    protected $fillable = ['page_id', 'page_version_id', 'locale', 'slug', 'published_at', 'published_by'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PageVersion::class, 'page_version_id');
    }
}
