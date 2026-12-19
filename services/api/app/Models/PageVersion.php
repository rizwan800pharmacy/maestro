<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['page_id', 'version', 'locale', 'title', 'slug', 'excerpt', 'blocks', 'seo', 'created_by'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'seo' => 'array'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
