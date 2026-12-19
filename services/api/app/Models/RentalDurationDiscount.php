<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class RentalDurationDiscount extends Model {
 protected $guarded=['id'];protected $casts=['percentage'=>'decimal:2','active'=>'boolean'];
 protected static function booted():void{static::creating(fn($item)=>$item->public_id??=(string)Str::ulid());}
 public function getRouteKeyName():string{return 'public_id';}
}
