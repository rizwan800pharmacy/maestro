<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class CarRental extends Model {
 protected $table = 'car_rentals'; protected $guarded = ['id']; protected $casts = ['pickup_date'=>'date:Y-m-d','return_date'=>'date:Y-m-d','hold_expires_at'=>'datetime','returned_at'=>'datetime','location_review_required'=>'boolean','return_inspection'=>'array','price_snapshot'=>'array','attribution'=>'array'];
 protected static function booted(): void { static::creating(fn($model) => $model->public_id ??= (string) Str::ulid()); }
 public function getRouteKeyName(): string { return 'public_id'; }
 public function vehicle() { return $this->belongsTo(RentalVehicle::class, 'rental_vehicle_id'); } public function customer() { return $this->belongsTo(RentalCustomer::class, 'rental_customer_id'); }
 public function account() { return $this->belongsTo(MaestroCustomerAccount::class, 'maestro_customer_account_id'); }
 public function returnBranch() { return $this->belongsTo(RentalLocation::class, 'return_branch_id'); }
 public function actualReturnBranch() { return $this->belongsTo(RentalLocation::class, 'actual_return_branch_id'); }
}
