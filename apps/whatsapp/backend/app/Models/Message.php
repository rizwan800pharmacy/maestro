<?php

namespace App\Models;

class Message extends TenantModel
{
    public $incrementing = false; // ULID string id
    protected $keyType = 'string';

    protected $fillable = [
        'id','tenant_id','conversation_id','direction','wamid','type','body','metadata',
        'send_status','sent_at','delivered_at','read_at','whatsapp_timestamp'
    ];

    protected $casts = [
        'metadata'     => 'array',
        'sent_at'      => 'datetime',
        'delivered_at' => 'datetime',
        'read_at'      => 'datetime',
        'whatsapp_timestamp' => 'datetime',
    ];

    /**
     * Get the timestamp for sorting messages chronologically.
     * Uses whatsapp_timestamp if available, otherwise falls back to created_at.
     */
    public function getSortableTimestampAttribute()
    {
        return $this->whatsapp_timestamp ?? $this->created_at;
    }

    public function conversation()
    {
        // FK: conversation_id → conversations.id
        return $this->belongsTo(Conversation::class);
    }

    public function messagePins()
    {
        return $this->hasMany(MessagePin::class, 'message_id', 'id');
    }
}
