<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    use SoftDeletes;

    protected $fillable = ['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'sha256', 'width', 'height', 'alt_text', 'copyright_holder', 'source_url', 'uploaded_by'];

    protected static function booted(): void
    {
        static::creating(fn (MediaAsset $asset) => $asset->public_id ??= (string) Str::ulid());
    }

    public function publicUrl(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function imageDeliveryUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/backend/api/v1/media/'.$this->public_id.'/file';
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }
}
