<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = ['supplier_organization_id', 'reference', 'name', 'country', 'emirate', 'city', 'storage_type', 'total_capacity_sqm', 'available_capacity_sqm', 'indicative_rate', 'rate_period', 'status', 'review_notes', 'submitted_at', 'approved_at', 'published_at', 'reviewed_by', 'description', 'supplier_terms', 'installments_enabled', 'max_installments', 'minimum_deposit_percent', 'clear_height', 'clear_height_unit', 'warehouse_area', 'warehouse_area_unit', 'open_storage_area', 'open_storage_area_unit', 'operation_type', 'price_unit', 'handling_fee', 'inbound_handling_fee', 'outbound_handling_fee', 'other_charges', 'air_conditioned', 'address', 'latitude', 'longitude', 'contact_phone', 'pallet_positions', 'loading_docks', 'operating_hours', 'fire_safety_system', 'security_24_7', 'backup_power', 'storage_categories', 'carrier_types', 'services', 'security_features', 'certifications', 'image_urls', 'video_urls'];

    protected $casts = ['total_capacity_sqm' => 'decimal:2', 'available_capacity_sqm' => 'decimal:2', 'indicative_rate' => 'decimal:2', 'minimum_deposit_percent' => 'decimal:2', 'clear_height' => 'decimal:2', 'warehouse_area' => 'decimal:2', 'open_storage_area' => 'decimal:2', 'handling_fee' => 'decimal:2', 'inbound_handling_fee' => 'decimal:2', 'outbound_handling_fee' => 'decimal:2', 'other_charges' => 'decimal:2', 'installments_enabled' => 'boolean', 'air_conditioned' => 'boolean', 'fire_safety_system' => 'boolean', 'security_24_7' => 'boolean', 'backup_power' => 'boolean', 'storage_categories' => 'array', 'carrier_types' => 'array', 'services' => 'array', 'security_features' => 'array', 'certifications' => 'array', 'image_urls' => 'array', 'video_urls' => 'array', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Warehouse $warehouse) => $warehouse->public_id ??= (string) Str::ulid());
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'supplier_organization_id');
    }

    public function capacityHolds(): HasMany
    {
        return $this->hasMany(CapacityHold::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(WarehouseReview::class);
    }
}
