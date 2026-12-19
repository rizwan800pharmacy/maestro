<?php

namespace App\Models;

class ConversationTag extends TenantModel
{
    protected $table = 'conversation_tags';

    protected $fillable = [
        'tenant_id',
        'name',
        'sort_order',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];
}
