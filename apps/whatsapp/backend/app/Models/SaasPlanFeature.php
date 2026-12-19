<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasPlanFeature extends Model
{
    protected $table = 'saas_plan_features';
    protected $connection = 'mysql';

    protected $fillable = [
        'plan_id',
        'feature_key',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function plan()
    {
        return $this->belongsTo(SaasPlan::class, 'plan_id');
    }
}
