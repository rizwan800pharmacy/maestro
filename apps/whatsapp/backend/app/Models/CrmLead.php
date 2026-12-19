<?php

namespace App\Models;

class CrmLead extends TenantModel
{
    protected $table = 'crm_leads';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'title',
        'value_decimal',
        'currency',
        'stage_id',
        'owner_user_id',
        'source_id',
        'expected_close_date',
        'status',
    ];

    protected $casts = [
        'value_decimal' => 'decimal:2',
        'expected_close_date' => 'date',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function stage()
    {
        return $this->belongsTo(CrmLeadStage::class, 'stage_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function source()
    {
        return $this->belongsTo(CrmLeadSource::class, 'source_id');
    }

    public function attributions()
    {
        return $this->hasMany(CrmLeadAttribution::class, 'lead_id');
    }

    public function bookings()
    {
        return $this->hasMany(AcademyBooking::class, 'lead_id');
    }
}
