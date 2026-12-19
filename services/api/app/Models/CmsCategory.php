<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class CmsCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    protected static function booted(): void
    {
        static::creating(fn (CmsCategory $category) => $category->public_id ??= (string) Str::ulid());
    }

    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'cms_category_page');
    }
}
