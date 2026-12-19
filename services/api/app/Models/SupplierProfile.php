<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierProfile extends Model
{
    protected $fillable = ['organization_id', 'contact_name', 'contact_email', 'contact_phone', 'country', 'city', 'address', 'trade_license_number', 'tax_registration_number', 'onboarding_status', 'approved_at', 'approved_by'];

    protected $casts = ['approved_at' => 'datetime'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
