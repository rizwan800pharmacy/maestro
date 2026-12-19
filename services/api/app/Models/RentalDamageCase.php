<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalDamageCase extends Model {
 protected $guarded=['id'];protected $casts=['resolved_at'=>'datetime'];
 protected static function booted():void {static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
 public function rental(){return $this->belongsTo(CarRental::class,'car_rental_id');}
}
