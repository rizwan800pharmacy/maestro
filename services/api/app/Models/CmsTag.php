<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class CmsTag extends Model
{
    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::creating(fn (CmsTag $tag) => $tag->public_id ??= (string) Str::ulid());
    }

    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'cms_page_tag');
    }
}
