<?php

namespace App\Models;

class AcademyStudent extends TenantModel
{
    protected $table = 'academy_students';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'first_name',
        'last_name',
        'display_name',
        'avatar_path',
        'date_of_birth',
        'age',
        'gender',
        'student_phone',
        'guardian_name',
        'guardian_phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'medical_notes',
        'skill_level',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'age' => 'integer',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function bookings()
    {
        return $this->hasMany(AcademyBooking::class, 'student_id');
    }

    public function sales()
    {
        return $this->hasMany(AcademySale::class, 'student_id');
    }

    public function payments()
    {
        return $this->hasMany(AcademyPayment::class, 'student_id');
    }
}
