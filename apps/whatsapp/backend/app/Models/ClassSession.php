<?php

namespace App\Models;

class ClassSession extends TenantModel
{
    protected $table = 'class_sessions';

    protected $fillable = [
        'tenant_id',
        'created_by',
        'class_title',
        'subject',
        'duration_minutes',
        'session_date',
        'start_time',
        'end_time',
        'location',
        'emirate',
        'staff_label',
        'day_of_week',
        'recurrence_rule',
        'recurrence_end_date',
        'capacity',
        'status',
        'notes',
    ];

    protected $casts = [
        'session_date' => 'date',
        'recurrence_end_date' => 'date',
        'duration_minutes' => 'integer',
        'capacity' => 'integer',
        'day_of_week' => 'integer',
    ];

    public function rosterEntries()
    {
        return $this->hasMany(ClassSessionRosterEntry::class, 'class_session_id')->orderBy('sort_order')->orderBy('id');
    }

    public function tenant()
    {
        return $this->belongsTo(SaasTenant::class, 'tenant_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
