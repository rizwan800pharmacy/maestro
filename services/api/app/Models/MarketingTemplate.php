<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MarketingTemplate extends Model
{
    protected $fillable = ['name', 'channel', 'subject', 'body', 'variables', 'status', 'created_by'];
    protected function casts(): array { return ['variables' => 'array']; }
    protected static function booted(): void { static::creating(fn (self $model) => $model->public_id ??= (string) Str::ulid()); }
    public function posts() { return $this->hasMany(MarketingPost::class, 'template_id'); }
}
