<?php

namespace App\Models;

class AcademyBooking extends TenantModel
{
    protected $table = 'academy_bookings';

    protected $fillable = [
        'tenant_id',
        'lead_id',
        'contact_id',
        'student_id',
        'sale_id',
        'package_id',
        'plan_id',
        'class_session_id',
        'assigned_user_id',
        'student_name',
        'student_phone',
        'age',
        'guardian_name',
        'guardian_phone',
        'status',
        'payment_status',
        'booking_date',
        'notes',
    ];

    protected $casts = [
        'age' => 'integer',
        'booking_date' => 'date',
    ];

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function student()
    {
        return $this->belongsTo(AcademyStudent::class, 'student_id');
    }

    public function sale()
    {
        return $this->belongsTo(AcademySale::class, 'sale_id');
    }

    public function package()
    {
        return $this->belongsTo(AcademyPackage::class, 'package_id');
    }

    public function plan()
    {
        return $this->belongsTo(AcademyPlan::class, 'plan_id');
    }

    public function classSession()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
