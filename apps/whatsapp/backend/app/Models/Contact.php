<?php

namespace App\Models;

class Contact extends TenantModel
{
    protected $table = 'contacts';

    protected $fillable = [
        'tenant_id',
        'owner_user_id',
        'source_id',
        'status',
        'language',
        'wa_id',        // e.g. WhatsApp ID
        'phone_e164',   // +9715...
        'name',
        'lastname',
        'locale',
        'labels',
        'blocked',
    ];

    protected $casts = [
        'blocked' => 'boolean',
        'labels'  => 'array',
    ];

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'contact_id');
    }

    public function messages()
    {
        return $this->hasManyThrough(Message::class, Conversation::class);
    }

    public function notes()
    {
        return $this->hasMany(ContactNote::class, 'contact_id');
    }

    public function optIns()
    {
        return $this->hasMany(ContactOptIn::class, 'contact_id');
    }

    public function timelineEvents()
    {
        return $this->hasMany(CrmTimelineEvent::class, 'contact_id');
    }

    public function attributions()
    {
        return $this->hasMany(CrmLeadAttribution::class, 'contact_id');
    }

    public function academyBookings()
    {
        return $this->hasMany(AcademyBooking::class, 'contact_id');
    }

    public function academyStudents()
    {
        return $this->hasMany(AcademyStudent::class, 'contact_id');
    }
}
