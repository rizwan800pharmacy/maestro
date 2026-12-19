<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalSupportRequest extends Model {
 protected $guarded=['id'];
 protected $casts=['notification_preferences'=>'array','consented_at'=>'datetime'];
 protected static function booted():void {static::creating(fn($model)=>$model->public_id ??= (string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
 public function rental(){return $this->belongsTo(CarRental::class,'car_rental_id');}
}
