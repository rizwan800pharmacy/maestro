<?php

namespace App\Models;

class ContactNote extends TenantModel
{
    protected $fillable = [
        'tenant_id',
        'contact_id',
        'agent_id',
        'note',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
