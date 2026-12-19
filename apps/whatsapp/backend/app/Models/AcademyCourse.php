<?php

namespace App\Models;

class AcademyCourse extends TenantModel
{
    protected $table = 'academy_courses';

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'category',
        'level',
        'description',
        'duration_minutes',
        'capacity',
        'default_location',
        'default_emirate',
        'active',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'capacity' => 'integer',
        'active' => 'boolean',
    ];

    public function packages()
    {
        return $this->hasMany(AcademyPackage::class, 'course_id');
    }
}
