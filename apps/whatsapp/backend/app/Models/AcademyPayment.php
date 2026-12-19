<?php

namespace App\Models;

class AcademyPayment extends TenantModel
{
    protected $table = 'academy_payments';

    protected $fillable = [
        'tenant_id',
        'sale_id',
        'lead_id',
        'contact_id',
        'student_id',
        'class_session_id',
        'received_by_user_id',
        'amount',
        'currency',
        'status',
        'method',
        'reference_no',
        'due_date',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'received_at' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(AcademySale::class, 'sale_id');
    }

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

    public function classSession()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }
}
