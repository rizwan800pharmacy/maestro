<?php

namespace App\Models;

class ContactOptIn extends TenantModel
{
    protected $table = 'contact_opt_ins';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'channel',
        'consent_text',
        'consented_at',
        'opt_in_at',
        'opt_out_at',
        'source_ref',
        'consent_meta_json',
    ];

    protected $casts = [
        'consented_at' => 'datetime',
        'opt_in_at' => 'datetime',
        'opt_out_at' => 'datetime',
        'consent_meta_json' => 'array',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}
