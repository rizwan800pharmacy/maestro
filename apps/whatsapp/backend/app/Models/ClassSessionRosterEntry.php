<?php

namespace App\Models;

class ClassSessionRosterEntry extends TenantModel
{
    protected $table = 'class_session_roster_entries';

    protected $fillable = [
        'tenant_id',
        'class_session_id',
        'student_id',
        'student_name',
        'student_phone',
        'age',
        'guardian_name',
        'guardian_phone',
        'social_media_flag',
        'payment_status',
        'payment_note',
        'remarks',
        'sort_order',
    ];

    protected $casts = [
        'age' => 'integer',
        'social_media_flag' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function student()
    {
        return $this->belongsTo(AcademyStudent::class, 'student_id');
    }
}
