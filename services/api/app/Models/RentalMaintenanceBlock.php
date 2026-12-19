<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalMaintenanceBlock extends Model {
 protected $guarded=['id'];
 protected $casts=['start_date'=>'date','end_date'=>'date'];
 protected static function booted():void { static::creating(fn($model)=>$model->public_id ??= (string) Str::ulid()); }
 public function getRouteKeyName():string { return 'public_id'; }
 public function vehicle() { return $this->belongsTo(RentalVehicle::class,'rental_vehicle_id'); }
}
