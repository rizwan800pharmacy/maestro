<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalVehicle extends Model {
 protected $table = 'rental_vehicles'; protected $guarded = ['id']; protected $casts = ['automatic_alternative_requests'=>'boolean','catalogue_metadata'=>'array','features'=>'array','features_ar'=>'array','image_gallery'=>'array','daily_rate'=>'decimal:2','weekly_rate'=>'decimal:2','monthly_rate'=>'decimal:2','deposit'=>'decimal:2'];
 protected static function booted(): void { static::creating(fn($model) => $model->public_id ??= (string) Str::ulid()); }
 public function getRouteKeyName(): string { return 'public_id'; }
 public function maintenanceBlocks() { return $this->hasMany(RentalMaintenanceBlock::class); }
 public function rentals() { return $this->hasMany(CarRental::class); }
 public function replacementProposals() { return $this->hasMany(RentalReplacementProposal::class); }
}
