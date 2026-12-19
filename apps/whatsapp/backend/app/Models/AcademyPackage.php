<?php

namespace App\Models;

class AcademyPackage extends TenantModel
{
    protected $table = 'academy_packages';

    protected $fillable = [
        'tenant_id',
        'course_id',
        'name',
        'code',
        'description',
        'category',
        'price',
        'currency',
        'duration_minutes',
        'capacity',
        'location',
        'emirate',
        'venue_type',
        'meeting_point',
        'terms_and_conditions',
        'whatsapp_cta_text',
        'image_path',
        'active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_minutes' => 'integer',
        'capacity' => 'integer',
        'active' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }

    public function plans()
    {
        return $this->hasMany(AcademyPlan::class, 'package_id');
    }
}
