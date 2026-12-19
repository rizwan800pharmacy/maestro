<?php

namespace App\Models;

class Media extends TenantModel
{
    // Table & key
    protected $table = 'media';      // avoid “medias” pluralization
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    // Allowed columns
    protected $fillable = [
        'tenant_id',
        'message_id',
        'kind',
        'storage_disk',
        'storage_path',
        'mime',
        'size_bytes',
        'sha256',
        'wa_media_id',
        'wa_url_expiry_at',
    'direction',
    ];

    protected $casts = [
        'wa_url_expiry_at' => 'datetime',
        'size_bytes'       => 'integer',
    ];

    public function message()
    {
        // FK is message_id (char(26))
        return $this->belongsTo(Message::class, 'message_id', 'id');
    }
}
