<?php

namespace App\Models;

class AcademySale extends TenantModel
{
    protected $table = 'academy_sales';

    protected $fillable = [
        'tenant_id',
        'lead_id',
        'contact_id',
        'student_id',
        'course_id',
        'package_id',
        'salesperson_user_id',
        'stage',
        'status',
        'quoted_amount',
        'discount_amount',
        'final_amount',
        'currency',
        'quoted_at',
        'closed_at',
        'close_reason',
        'notes',
    ];

    protected $casts = [
        'quoted_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'quoted_at' => 'date',
        'closed_at' => 'date',
    ];

    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }

    public function package()
    {
        return $this->belongsTo(AcademyPackage::class, 'package_id');
    }

    public function salesperson()
    {
        return $this->belongsTo(User::class, 'salesperson_user_id');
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

    public function payments()
    {
        return $this->hasMany(AcademyPayment::class, 'sale_id');
    }
}
